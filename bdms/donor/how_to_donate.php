<?php include 'header_donor.php'; ?>

<div class="row">
  <div class="col-lg-8 mx-auto grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">How to Donate Blood</h4>

        <?php if (isset($_GET['msg'])): ?>
          <div class="alert alert-success">
            <?php echo htmlspecialchars($_GET['msg']); ?>
          </div>
        <?php endif; ?>

        <p class="mb-3">
          Thank you for submitting your donor profile. Your RHU and the central admin can now review your information.
          Once you are cleared and scheduled, follow the steps below:
        </p>

        <ol>
          <li>
            <strong>Wait for confirmation from your RHU or Hospital.</strong><br>
            You will be contacted through your preferred contact method (Phone / SMS / Email / WhatsApp) for:
            <ul>
              <li>Approval status of your donor profile</li>
              <li>Final schedule, date and time for donation</li>
              <li>Exact location (RHU or hospital) where you will donate</li>
            </ul>
          </li>

          <li class="mt-3">
            <strong>Prepare the required documents.</strong><br>
            Typically:
            <ul>
              <li>Valid ID (Government ID / School ID / Company ID)</li>
              <li>Any medical records relevant to your conditions (if applicable)</li>
            </ul>
          </li>

          <li class="mt-3">
            <strong>Follow pre-donation guidelines.</strong><br>
            For your safety:
            <ul>
              <li>Have enough sleep the day before donation.</li>
              <li>Drink plenty of water.</li>
              <li>Eat a light meal, avoid high-fat foods before donating.</li>
              <li>Do not drink alcohol or smoke before donating blood.</li>
            </ul>
          </li>

          <li class="mt-3">
            <strong>Go to the scheduled RHU / Hospital.</strong><br>
            Arrive on time with your ID and follow the instructions of the staff:
            <ul>
              <li>Sign the consent form.</li>
              <li>Undergo vital signs and hemoglobin check.</li>
              <li>Proceed with donation if you are cleared.</li>
            </ul>
          </li>

          <li class="mt-3">
            <strong>Post-donation care.</strong><br>
            After donating:
            <ul>
              <li>Rest for a few minutes and take the snacks provided.</li>
              <li>Avoid heavy lifting or strenuous exercise for the rest of the day.</li>
              <li>Drink extra fluids for the next 24 hours.</li>
            </ul>
          </li>
        </ol>

        <p class="mt-4">
          You may return to the <a href="approval_form.php">Donor Profile page</a> anytime to review your submitted information.
        </p>
      </div>
    </div>
  </div>
</div>

<?php include 'footer_donor.php'; ?>
