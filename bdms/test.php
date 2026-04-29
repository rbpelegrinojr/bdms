<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>SMS Gateway Test</title>
  <style>
    body{font-family:Arial;max-width:760px;margin:30px auto;padding:10px}
    input, textarea{width:100%;padding:10px;margin:6px 0}
    button{padding:10px 14px;cursor:pointer}
    pre{background:#111;color:#0f0;padding:12px;border-radius:8px;overflow:auto}
  </style>
</head>
<body>
  <h2>SMS Gateway Test (Manual)</h2>

  <label>Contact Number (09xxxxxxxxx or 63xxxxxxxxxx)</label>
  <input id="contact" placeholder="09xxxxxxxxx">

  <label>Message</label>
  <textarea id="msg" rows="4" placeholder="Type your message here..."></textarea>

  <button onclick="sendSMS()">Send SMS</button>

  <pre id="out">Ready.</pre>

  <script>
    async function sendSMS(){
      const contact = document.getElementById('contact').value.trim();
      const msg = document.getElementById('msg').value.trim();
      const out = document.getElementById('out');

      out.textContent = "Sending...";

      const body = new URLSearchParams({
        contact_number: contact,
        message: msg
      }).toString();

      try{
        const res = await fetch("sms.php", {
          method: "POST",
          headers: {"Content-Type":"application/x-www-form-urlencoded"},
          body
        });

        const data = await res.json();
        out.textContent = JSON.stringify(data, null, 2);
      }catch(e){
        out.textContent = "Error: " + e;
      }
    }
  </script>
</body>
</html>