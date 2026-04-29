<?php
include 'header.php';

/* =========================================
   FILTERS
========================================= */
$filter_rhu_id      = isset($_GET['rhu_id']) ? (int)$_GET['rhu_id'] : 0;
$filter_hospital_id = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : 0;

/* =========================================
   LOAD FILTER DROPDOWNS
========================================= */
$rhu_list = array();
$rhu_q = mysqli_query($con, "SELECT rhu_id, center_name FROM rhu_users WHERE status = 'Approved' ORDER BY center_name ASC");
while ($r = mysqli_fetch_assoc($rhu_q)) {
    $rhu_list[] = $r;
}

$hospital_list = array();
$hospital_q = mysqli_query($con, "SELECT hospital_id, hospital_name FROM hospitals WHERE status = 'Active' ORDER BY hospital_name ASC");
while ($h = mysqli_fetch_assoc($hospital_q)) {
    $hospital_list[] = $h;
}

/* =========================================
   COMMON DONOR WHERE CLAUSE
========================================= */
$donor_where = array();
$donor_where[] = "d.approval_status = 'Approved'";

if ($filter_rhu_id > 0) {
    $donor_where[] = "d.rhu_id = '" . mysqli_real_escape_string($con, $filter_rhu_id) . "'";
}

if ($filter_hospital_id > 0) {
    $donor_where[] = "d.donor_id IN (
        SELECT DISTINCT donor_id 
        FROM donation_requests 
        WHERE hospital_id = '" . mysqli_real_escape_string($con, $filter_hospital_id) . "'
    )";
}

$donor_where_sql = implode(" AND ", $donor_where);

/* =========================================
   1) BLOOD TYPE + GENDER COUNTS
========================================= */
$blood_gender_sql = "
    SELECT d.blood_type, d.gender, COUNT(*) AS total
    FROM donors d
    WHERE $donor_where_sql
      AND d.blood_type IS NOT NULL AND d.blood_type <> ''
    GROUP BY d.blood_type, d.gender
    ORDER BY d.blood_type, d.gender
";
$blood_gender_query = mysqli_query($con, $blood_gender_sql);

$stats = array(); // [blood_type][gender] = total

while ($row = mysqli_fetch_assoc($blood_gender_query)) {
    $bt = $row['blood_type'];
    $gender = $row['gender'];
    $total = (int)$row['total'];

    if (!isset($stats[$bt])) {
        $stats[$bt] = array('Male' => 0, 'Female' => 0, 'Other' => 0);
    }

    $g = strtolower(trim($gender));
    if ($g == 'male' || $g == 'm') {
        $stats[$bt]['Male'] += $total;
    } elseif ($g == 'female' || $g == 'f') {
        $stats[$bt]['Female'] += $total;
    } else {
        $stats[$bt]['Other'] += $total;
    }
}

$blood_types   = array();
$all_counts    = array();
$male_counts   = array();
$female_counts = array();
$other_counts  = array();

foreach ($stats as $bt => $genders) {
    $blood_types[] = $bt;

    $m = isset($genders['Male']) ? (int)$genders['Male'] : 0;
    $f = isset($genders['Female']) ? (int)$genders['Female'] : 0;
    $o = isset($genders['Other']) ? (int)$genders['Other'] : 0;

    $male_counts[]   = $m;
    $female_counts[] = $f;
    $other_counts[]  = $o;
    $all_counts[]    = $m + $f + $o;
}

/* =========================================
   2) GENDER TOTAL COUNTS
========================================= */
$gender_total_sql = "
    SELECT d.gender, COUNT(*) AS total
    FROM donors d
    WHERE $donor_where_sql
      AND d.gender IS NOT NULL AND d.gender <> ''
    GROUP BY d.gender
    ORDER BY d.gender ASC
";
$gender_total_q = mysqli_query($con, $gender_total_sql);

$gender_labels = array();
$gender_totals = array();

while ($row = mysqli_fetch_assoc($gender_total_q)) {
    $gender_labels[] = $row['gender'];
    $gender_totals[] = (int)$row['total'];
}

/* =========================================
   3) DONORS BY RHU
========================================= */
$rhu_graph_where = array();
$rhu_graph_where[] = "d.approval_status = 'Approved'";

if ($filter_rhu_id > 0) {
    $rhu_graph_where[] = "d.rhu_id = '" . mysqli_real_escape_string($con, $filter_rhu_id) . "'";
}

if ($filter_hospital_id > 0) {
    $rhu_graph_where[] = "d.donor_id IN (
        SELECT DISTINCT donor_id 
        FROM donation_requests 
        WHERE hospital_id = '" . mysqli_real_escape_string($con, $filter_hospital_id) . "'
    )";
}

$rhu_graph_sql = "
    SELECT r.center_name AS rhu_name, COUNT(d.donor_id) AS total
    FROM donors d
    LEFT JOIN rhu_users r ON d.rhu_id = r.rhu_id
    WHERE " . implode(" AND ", $rhu_graph_where) . "
    GROUP BY d.rhu_id
    ORDER BY r.center_name ASC
";
$rhu_graph_q = mysqli_query($con, $rhu_graph_sql);

$rhu_labels = array();
$rhu_totals = array();

while ($row = mysqli_fetch_assoc($rhu_graph_q)) {
    $rhu_labels[] = !empty($row['rhu_name']) ? $row['rhu_name'] : 'Unassigned RHU';
    $rhu_totals[] = (int)$row['total'];
}

/* =========================================
   4) DONORS BY HOSPITAL
   Counts DISTINCT donors from donation_requests
========================================= */
$hospital_graph_where = array();
$hospital_graph_where[] = "d.approval_status = 'Approved'";

if ($filter_rhu_id > 0) {
    $hospital_graph_where[] = "d.rhu_id = '" . mysqli_real_escape_string($con, $filter_rhu_id) . "'";
}

if ($filter_hospital_id > 0) {
    $hospital_graph_where[] = "dr.hospital_id = '" . mysqli_real_escape_string($con, $filter_hospital_id) . "'";
}

$hospital_graph_sql = "
    SELECT h.hospital_name, COUNT(DISTINCT d.donor_id) AS total
    FROM donation_requests dr
    INNER JOIN donors d ON dr.donor_id = d.donor_id
    INNER JOIN hospitals h ON dr.hospital_id = h.hospital_id
    WHERE " . implode(" AND ", $hospital_graph_where) . "
    GROUP BY dr.hospital_id
    ORDER BY h.hospital_name ASC
";
$hospital_graph_q = mysqli_query($con, $hospital_graph_sql);

$hospital_labels = array();
$hospital_totals = array();

while ($row = mysqli_fetch_assoc($hospital_graph_q)) {
    $hospital_labels[] = $row['hospital_name'];
    $hospital_totals[] = (int)$row['total'];
}
?>

<div class="row mb-3">
  <div class="col-12">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Graph Filters</h4>
        <form method="get" class="row">
          <div class="col-md-4 mb-2">
            <label for="rhu_id">Filter by RHU</label>
            <select name="rhu_id" id="rhu_id" class="form-control">
              <option value="0">All RHUs</option>
              <?php foreach ($rhu_list as $rhu) { ?>
                <option value="<?php echo (int)$rhu['rhu_id']; ?>" <?php if ($filter_rhu_id == $rhu['rhu_id']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($rhu['center_name']); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="col-md-4 mb-2">
            <label for="hospital_id">Filter by Hospital</label>
            <select name="hospital_id" id="hospital_id" class="form-control">
              <option value="0">All Hospitals</option>
              <?php foreach ($hospital_list as $hospital) { ?>
                <option value="<?php echo (int)$hospital['hospital_id']; ?>" <?php if ($filter_hospital_id == $hospital['hospital_id']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($hospital['hospital_name']); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="col-md-4 mb-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary me-2">Apply Filter</button>
            <a href="graphs_view.php" class="btn btn-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h4 class="card-title mb-0">Blood Types (Pie)</h4>
          <div>
            <label for="genderFilter" class="me-2">Filter by Gender:</label>
            <select id="genderFilter" class="form-select form-select-sm" style="width:auto; display:inline-block;">
              <option value="all">All</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="other">Other</option>
            </select>
          </div>
        </div>
        <div style="width: 100%; max-width: 600px; margin: auto;">
          <canvas id="bloodTypeChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Blood Type by Gender (Bar)</h4>
        <p class="card-description">
          Comparison of total male, female, and other donors per blood type.
        </p>
        <div style="width: 100%; max-width: 700px; margin: auto;">
          <canvas id="bloodTypeGenderBar"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Donors by Gender</h4>
        <div style="width: 100%; max-width: 600px; margin: auto;">
          <canvas id="genderChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Number of Donors by RHU</h4>
        <div style="width: 100%; max-width: 700px; margin: auto;">
          <canvas id="rhuChart"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Number of Donors by Hospital</h4>
        <p class="card-description">
          Based on distinct approved donors with hospital donation requests.
        </p>
        <div style="width: 100%; max-width: 1000px; margin: auto;">
          <canvas id="hospitalChart"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const bloodTypes     = <?php echo json_encode($blood_types); ?>;
  const allCounts      = <?php echo json_encode($all_counts); ?>;
  const maleCounts     = <?php echo json_encode($male_counts); ?>;
  const femaleCounts   = <?php echo json_encode($female_counts); ?>;
  const otherCounts    = <?php echo json_encode($other_counts); ?>;

  const genderLabels   = <?php echo json_encode($gender_labels); ?>;
  const genderTotals   = <?php echo json_encode($gender_totals); ?>;

  const rhuLabels      = <?php echo json_encode($rhu_labels); ?>;
  const rhuTotals      = <?php echo json_encode($rhu_totals); ?>;

  const hospitalLabels = <?php echo json_encode($hospital_labels); ?>;
  const hospitalTotals = <?php echo json_encode($hospital_totals); ?>;

  // PIE CHART
  const pieCtx = document.getElementById('bloodTypeChart').getContext('2d');

  const pieChart = new Chart(pieCtx, {
    type: 'pie',
    data: {
      labels: bloodTypes,
      datasets: [{
        label: 'Blood Type Count',
        data: allCounts,
        borderWidth: 1,
        backgroundColor: [
          '#e6194B', '#3cb44b', '#ffe119', '#4363d8',
          '#f58231', '#911eb4', '#46f0f0', '#f032e6',
          '#800000', '#9A6324', '#808000', '#469990'
        ]
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            font: { size: 14 }
          }
        },
        title: {
          display: true,
          text: 'Blood Types - All Donors',
          font: { size: 18, weight: 'bold' }
        }
      }
    }
  });

  document.getElementById('genderFilter').addEventListener('change', function() {
    const val = this.value;

    if (val === 'male') {
      pieChart.data.datasets[0].data = maleCounts;
      pieChart.options.plugins.title.text = 'Blood Types - Male Donors';
    } else if (val === 'female') {
      pieChart.data.datasets[0].data = femaleCounts;
      pieChart.options.plugins.title.text = 'Blood Types - Female Donors';
    } else if (val === 'other') {
      pieChart.data.datasets[0].data = otherCounts;
      pieChart.options.plugins.title.text = 'Blood Types - Other Donors';
    } else {
      pieChart.data.datasets[0].data = allCounts;
      pieChart.options.plugins.title.text = 'Blood Types - All Donors';
    }

    pieChart.update();
  });

  // BLOOD TYPE BY GENDER BAR
  const barCtx = document.getElementById('bloodTypeGenderBar').getContext('2d');
  new Chart(barCtx, {
    type: 'bar',
    data: {
      labels: bloodTypes,
      datasets: [
        {
          label: 'Male',
          data: maleCounts,
          backgroundColor: 'rgba(54, 162, 235, 0.7)'
        },
        {
          label: 'Female',
          data: femaleCounts,
          backgroundColor: 'rgba(255, 99, 132, 0.7)'
        },
        {
          label: 'Other',
          data: otherCounts,
          backgroundColor: 'rgba(255, 206, 86, 0.7)'
        }
      ]
    },
    options: {
      responsive: true,
      scales: {
        x: {
          title: {
            display: true,
            text: 'Blood Type'
          }
        },
        y: {
          beginAtZero: true,
          title: {
            display: true,
            text: 'Number of Donors'
          }
        }
      },
      plugins: {
        legend: {
          position: 'top'
        },
        title: {
          display: true,
          text: 'Donor Count by Blood Type and Gender'
        }
      }
    }
  });

  // GENDER CHART
  const genderCtx = document.getElementById('genderChart').getContext('2d');
  new Chart(genderCtx, {
    type: 'doughnut',
    data: {
      labels: genderLabels,
      datasets: [{
        data: genderTotals,
        backgroundColor: [
          'rgba(54, 162, 235, 0.7)',
          'rgba(255, 99, 132, 0.7)',
          'rgba(255, 206, 86, 0.7)',
          'rgba(75, 192, 192, 0.7)'
        ]
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'bottom' },
        title: {
          display: true,
          text: 'Approved Donors by Gender'
        }
      }
    }
  });

  // RHU CHART
  const rhuCtx = document.getElementById('rhuChart').getContext('2d');
  new Chart(rhuCtx, {
    type: 'bar',
    data: {
      labels: rhuLabels,
      datasets: [{
        label: 'Number of Donors',
        data: rhuTotals,
        backgroundColor: 'rgba(153, 102, 255, 0.7)'
      }]
    },
    options: {
      responsive: true,
      scales: {
        y: {
          beginAtZero: true,
          title: {
            display: true,
            text: 'Donors'
          }
        },
        x: {
          title: {
            display: true,
            text: 'RHU'
          }
        }
      },
      plugins: {
        legend: { display: false },
        title: {
          display: true,
          text: 'Number of Donors per RHU'
        }
      }
    }
  });

  // HOSPITAL CHART
  const hospitalCtx = document.getElementById('hospitalChart').getContext('2d');
  new Chart(hospitalCtx, {
    type: 'bar',
    data: {
      labels: hospitalLabels,
      datasets: [{
        label: 'Distinct Donors',
        data: hospitalTotals,
        backgroundColor: 'rgba(75, 192, 192, 0.7)'
      }]
    },
    options: {
      responsive: true,
      indexAxis: 'y',
      scales: {
        x: {
          beginAtZero: true,
          title: {
            display: true,
            text: 'Number of Donors'
          }
        },
        y: {
          title: {
            display: true,
            text: 'Hospital'
          }
        }
      },
      plugins: {
        legend: { display: false },
        title: {
          display: true,
          text: 'Number of Donors per Hospital'
        }
      }
    }
  });
});
</script>

<?php include 'footer.php'; ?>