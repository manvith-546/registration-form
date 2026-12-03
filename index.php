<?php
/* =====================================================================
   ONLINE REGISTRATION FORM - single file (HTML + CSS + jQuery + PHP)
   Run:  php -S localhost:8000   then open http://localhost:8000
   ---------------------------------------------------------------------
   PART 1 - PHP: runs only when the form is submitted (POST via AJAX).
            Validates the data and returns formatted HTML as JSON.
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');


    // ---------- helper: clean input ----------
    function clean($key) {
        return isset($_POST[$key]) ? trim(htmlspecialchars($_POST[$key], ENT_QUOTES, 'UTF-8')) : '';
    }

    $fullname = clean('fullname');
    $dob      = clean('dob');
    $email    = clean('email');
    $phone    = clean('phone');
    $gender   = clean('gender');
    $usn      = strtoupper(clean('usn'));
    $branch   = clean('branch');
    $semester = clean('semester');
    $cgpa     = clean('cgpa');
    $address  = clean('address');
    $agree    = clean('agree');
    $skills   = isset($_POST['skills']) && is_array($_POST['skills'])
                ? array_map(fn($s) => htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8'), $_POST['skills'])
                : [];

    // ---------- validation ----------
    $errors = [];

    if (!preg_match('/^[A-Za-z .]{3,50}$/', $fullname))            $errors[] = 'Full name is invalid.';
    if (!filter_var(html_entity_decode($email), FILTER_VALIDATE_EMAIL)) $errors[] = 'Email address is invalid.';
    if (!preg_match('/^[6-9]\d{9}$/', $phone))                      $errors[] = 'Phone number must be a valid 10-digit mobile number.';
    if (!in_array($gender, ['Male', 'Female', 'Other'], true))      $errors[] = 'Please select a gender.';
    if (!preg_match('/^[0-9][A-Z]{2}[0-9]{2}[A-Z]{2}[0-9]{3}$/', $usn)) $errors[] = 'USN format is invalid.';
    if ($branch === '')                                             $errors[] = 'Please select a branch.';
    if (!ctype_digit($semester) || $semester < 1 || $semester > 8)  $errors[] = 'Semester must be 1 to 8.';
    if ($cgpa !== '' && (!is_numeric($cgpa) || $cgpa < 0 || $cgpa > 10)) $errors[] = 'CGPA must be between 0 and 10.';
    if (strlen($address) < 10)                                      $errors[] = 'Address is too short.';
    if ($agree !== 'yes')                                           $errors[] = 'You must accept the declaration.';

    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob) {
        $errors[] = 'Date of birth is invalid.';
    } else {
        $age = $d->diff(new DateTime())->y;
        if ($age < 15 || $age > 60) $errors[] = 'Age must be between 15 and 60.';
    }

    if ($errors) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    // ---------- success: build formatted output ----------
    date_default_timezone_set('Asia/Kolkata');
    $regId     = 'REG' . date('Ymd') . '-' . strtoupper(substr(md5($usn . microtime()), 0, 5));
    $submitted = date('d M Y, h:i A');
    $dobNice   = $d->format('d M Y') . " ({$age} yrs)";
    $skillHtml = $skills ? implode('', array_map(fn($s) => "<span class='chip'>$s</span>", $skills)) : '<em>None selected</em>';
    $cgpaText  = $cgpa === '' ? '<em>Not provided</em>' : number_format((float)$cgpa, 2);
    $addrHtml  = nl2br($address);

    $html = <<<HTML
    <div class="success-head">
      <div class="tick">&#10003;</div>
      <div>
        <h2>Registration Successful!</h2>
        <p>Thank you, <strong>{$fullname}</strong>. Your details have been recorded.</p>
      </div>
    </div>

    <p class="reg-id">Registration ID: <strong>{$regId}</strong> &nbsp;|&nbsp; Submitted on: {$submitted}</p>

    <table class="details">
      <tr><th>Full Name</th><td>{$fullname}</td></tr>
      <tr><th>Date of Birth</th><td>{$dobNice}</td></tr>
      <tr><th>Gender</th><td>{$gender}</td></tr>
      <tr><th>Email</th><td>{$email}</td></tr>
      <tr><th>Phone</th><td>+91 {$phone}</td></tr>
      <tr><th>USN</th><td>{$usn}</td></tr>
      <tr><th>Branch</th><td>{$branch}</td></tr>
      <tr><th>Semester</th><td>{$semester}</td></tr>
      <tr><th>CGPA</th><td>{$cgpaText}</td></tr>
      <tr><th>Skills</th><td>{$skillHtml}</td></tr>
      <tr><th>Address</th><td>{$addrHtml}</td></tr>
    </table>

    <div class="result-actions">
      <button type="button" class="btn btn-secondary" id="newBtn">New Registration</button>
      <button type="button" class="btn btn-primary" id="printBtn">Print</button>
    </div>
HTML;

    // (Optional) save each registration to a CSV file on the server
    $fp = @fopen(__DIR__ . '/registrations.csv', 'a');
    if ($fp) {
        fputcsv($fp, [$regId, $submitted, $fullname, $dob, $gender, $email, $phone, $usn, $branch, $semester, $cgpa, implode('|', $skills), $address]);
        fclose($fp);
    }

    echo json_encode(['success' => true, 'html' => $html]);
    exit;
}
/* ===================== PART 2 - PAGE (HTML + CSS + jQuery) ===================== */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Online Registration Form</title>
  <style>
/* ========== Base ========== */
* { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: "Segoe UI", Roboto, Arial, sans-serif;
  background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%);
  color: #1e293b;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.banner {
  background: linear-gradient(90deg, #4338ca, #6366f1);
  color: #fff;
  text-align: center;
  padding: 2rem 1rem;
}
.banner h1 { font-size: 2rem; margin-bottom: .4rem; }
.banner p  { opacity: .9; }

.container {
  width: 100%;
  max-width: 820px;
  margin: -1.5rem auto 2rem;
  padding: 0 1rem;
  flex: 1;
}

/* ========== Form ========== */
form, #result {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(67, 56, 202, .12);
  padding: 2rem;
}

fieldset {
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 1.2rem 1.4rem .4rem;
  margin-bottom: 1.4rem;
}
legend {
  font-weight: 600;
  color: #4338ca;
  padding: 0 .5rem;
}

.row { display: flex; gap: 1rem; }
.row .field { flex: 1; }

.field { margin-bottom: 1rem; }
.field > label { display: block; font-weight: 600; font-size: .92rem; margin-bottom: .35rem; }

input[type=text], input[type=email], input[type=tel],
input[type=date], input[type=number], select, textarea {
  width: 100%;
  padding: .65rem .8rem;
  border: 1.5px solid #cbd5e1;
  border-radius: 8px;
  font-size: .95rem;
  transition: border-color .2s, box-shadow .2s;
  font-family: inherit;
}
input:focus, select:focus, textarea:focus {
  outline: none;
  border-color: #6366f1;
  box-shadow: 0 0 0 3px rgba(99, 102, 241, .18);
}
.invalid { border-color: #dc2626 !important; }
.valid   { border-color: #16a34a !important; }

.inline { display: flex; flex-wrap: wrap; gap: 1.2rem; font-size: .95rem; }
.inline label { cursor: pointer; }
.terms { font-weight: 400 !important; cursor: pointer; }

.error { color: #dc2626; font-size: .8rem; display: block; min-height: 1em; margin-top: .2rem; }

/* ========== Buttons ========== */
.actions { display: flex; justify-content: flex-end; gap: .8rem; }
.btn {
  padding: .75rem 1.8rem;
  border: none;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: transform .1s, background .2s;
}
.btn:active { transform: scale(.97); }
.btn-primary   { background: #4338ca; color: #fff; }
.btn-primary:hover { background: #3730a3; }
.btn-primary:disabled { background: #a5b4fc; cursor: wait; }
.btn-secondary { background: #e2e8f0; color: #334155; }
.btn-secondary:hover { background: #cbd5e1; }

/* ========== Result card (output from PHP) ========== */
.hidden { display: none; }

.success-head {
  display: flex;
  align-items: center;
  gap: .8rem;
  background: #dcfce7;
  color: #166534;
  border-radius: 8px;
  padding: 1rem 1.2rem;
  margin-bottom: 1.5rem;
}
.success-head .tick {
  background: #16a34a;
  color: #fff;
  width: 36px; height: 36px;
  border-radius: 50%;
  display: grid; place-items: center;
  font-size: 1.2rem;
  flex-shrink: 0;
}

.reg-id { font-size: .9rem; color: #64748b; margin-bottom: 1rem; }
.reg-id strong { color: #4338ca; }

.details { width: 100%; border-collapse: collapse; }
.details th, .details td {
  text-align: left;
  padding: .75rem 1rem;
  border-bottom: 1px solid #e2e8f0;
}
.details th { width: 35%; background: #f8fafc; color: #475569; font-weight: 600; }
.details tr:hover td { background: #f5f3ff; }

.chip {
  display: inline-block;
  background: #e0e7ff;
  color: #3730a3;
  border-radius: 999px;
  padding: .15rem .7rem;
  margin: .1rem .2rem .1rem 0;
  font-size: .85rem;
}

.server-errors {
  background: #fee2e2;
  color: #991b1b;
  border-radius: 8px;
  padding: 1rem 1.2rem;
  margin-bottom: 1rem;
}
.server-errors ul { margin-left: 1.2rem; }

.result-actions { margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: .8rem; }

footer { text-align: center; padding: 1rem; font-size: .85rem; color: #64748b; }

/* ========== Responsive ========== */
@media (max-width: 600px) {
  .row { flex-direction: column; gap: 0; }
  .banner h1 { font-size: 1.5rem; }
  form, #result { padding: 1.2rem; }
}

/* ========== Print view: only the result card ========== */
@media print {
  .banner, footer, form, .result-actions { display: none !important; }
  body { background: #fff; }
  #result { box-shadow: none; }
}
</style>
  <!-- jQuery from CDN -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>

  <header class="banner">
    <h1>Student Registration Portal</h1>
    <p>Fill in the details below and click <strong>Register</strong></p>
  </header>

  <main class="container">
    <!-- ============ REGISTRATION FORM ============ -->
    <form id="regForm" action="index.php" method="POST" novalidate>
      <fieldset>
        <legend>Personal Details</legend>

        <div class="row">
          <div class="field">
            <label for="fullname">Full Name *</label>
            <input type="text" id="fullname" name="fullname" placeholder="e.g. Manvith Kumar">
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="dob">Date of Birth *</label>
            <input type="date" id="dob" name="dob">
            <small class="error"></small>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" placeholder="you@example.com">
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="phone">Phone *</label>
            <input type="tel" id="phone" name="phone" placeholder="10-digit mobile number" maxlength="10">
            <small class="error"></small>
          </div>
        </div>

        <div class="field">
          <label>Gender *</label>
          <div class="inline">
            <label><input type="radio" name="gender" value="Male"> Male</label>
            <label><input type="radio" name="gender" value="Female"> Female</label>
            <label><input type="radio" name="gender" value="Other"> Other</label>
          </div>
          <small class="error" id="genderError"></small>
        </div>
      </fieldset>

      <fieldset>
        <legend>Academic Details</legend>

        <div class="row">
          <div class="field">
            <label for="usn">USN *</label>
            <input type="text" id="usn" name="usn" placeholder="e.g. 4VP22CS001">
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="branch">Branch *</label>
            <select id="branch" name="branch">
              <option value="">-- Select Branch --</option>
              <option>Computer Science &amp; Engineering</option>
              <option>Information Science &amp; Engineering</option>
              <option>Electronics &amp; Communication</option>
              <option>Electrical &amp; Electronics</option>
              <option>Mechanical Engineering</option>
              <option>Civil Engineering</option>
            </select>
            <small class="error"></small>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="semester">Semester *</label>
            <select id="semester" name="semester">
              <option value="">-- Select --</option>
              <option>1</option><option>2</option><option>3</option><option>4</option>
              <option>5</option><option>6</option><option>7</option><option>8</option>
            </select>
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="cgpa">CGPA</label>
            <input type="number" id="cgpa" name="cgpa" step="0.01" min="0" max="10" placeholder="0.00 - 10.00">
            <small class="error"></small>
          </div>
        </div>

        <div class="field">
          <label>Skills</label>
          <div class="inline">
            <label><input type="checkbox" name="skills[]" value="HTML/CSS"> HTML/CSS</label>
            <label><input type="checkbox" name="skills[]" value="JavaScript"> JavaScript</label>
            <label><input type="checkbox" name="skills[]" value="PHP"> PHP</label>
            <label><input type="checkbox" name="skills[]" value="Python"> Python</label>
            <label><input type="checkbox" name="skills[]" value="Java"> Java</label>
          </div>
        </div>

        <div class="field">
          <label for="address">Address *</label>
          <textarea id="address" name="address" rows="3" placeholder="House no, Street, City, PIN"></textarea>
          <small class="error"></small>
        </div>

        <div class="field">
          <label class="terms"><input type="checkbox" id="agree" name="agree" value="yes">
            I confirm that the information given above is true.</label>
          <small class="error" id="agreeError"></small>
        </div>
      </fieldset>

      <div class="actions">
        <button type="reset" class="btn btn-secondary">Clear</button>
        <button type="submit" class="btn btn-primary" id="submitBtn">Register</button>
      </div>
    </form>

    <!-- ============ RESULT (filled by PHP response) ============ -->
    <section id="result" class="hidden"></section>
  </main>

  <footer>&copy; <span id="year"></span> Online Registration &middot; HTML · CSS · jQuery · PHP</footer>

  <script>
/* =========================================================
   Client-side logic (jQuery)
   - validates fields live and on submit
   - sends data to submit.php with AJAX
   - displays the formatted HTML returned by PHP
   ========================================================= */
$(function () {

  $("#year").text(new Date().getFullYear());

  // ---------- validation rules ----------
  const rules = {
    fullname: v => /^[A-Za-z .]{3,50}$/.test(v) || "Enter a valid name (letters only, 3-50 chars)",
    dob:      v => {
      if (!v) return "Select your date of birth";
      const age = (Date.now() - new Date(v)) / (365.25 * 24 * 3600 * 1000);
      return (age >= 15 && age <= 60) || "Age must be between 15 and 60";
    },
    email:    v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || "Enter a valid email address",
    phone:    v => /^[6-9]\d{9}$/.test(v) || "Enter a valid 10-digit mobile number",
    usn:      v => /^[0-9][A-Za-z]{2}[0-9]{2}[A-Za-z]{2}[0-9]{3}$/.test(v) || "Enter a valid USN (e.g. 4VP22CS001)",
    branch:   v => v !== "" || "Select your branch",
    semester: v => v !== "" || "Select your semester",
    cgpa:     v => v === "" || (v >= 0 && v <= 10) || "CGPA must be between 0 and 10",
    address:  v => v.trim().length >= 10 || "Address must be at least 10 characters"
  };

  function validateField($el) {
    const name = $el.attr("name");
    if (!rules[name]) return true;
    const result = rules[name]($el.val().trim());
    const $err = $el.siblings(".error");
    if (result === true) {
      $el.removeClass("invalid").addClass("valid");
      $err.text("");
      return true;
    }
    $el.removeClass("valid").addClass("invalid");
    $err.text(result);
    return false;
  }

  // live validation
  $("#regForm").on("blur input change", "input, select, textarea", function () {
    if ($(this).is(":radio, :checkbox")) return;
    validateField($(this));
  });

  // only digits in phone; uppercase USN
  $("#phone").on("input", function () { this.value = this.value.replace(/\D/g, ""); });
  $("#usn").on("input", function () { this.value = this.value.toUpperCase(); });

  function validateAll() {
    let ok = true;
    $("#regForm").find("input:not(:radio,:checkbox), select, textarea").each(function () {
      if (!validateField($(this))) ok = false;
    });
    if (!$("input[name=gender]:checked").length) {
      $("#genderError").text("Select your gender"); ok = false;
    } else $("#genderError").text("");
    if (!$("#agree").is(":checked")) {
      $("#agreeError").text("You must confirm the declaration"); ok = false;
    } else $("#agreeError").text("");
    return ok;
  }

  // ---------- submit (button click) ----------
  $("#regForm").on("submit", function (e) {
    e.preventDefault();
    if (!validateAll()) {
      $("html, body").animate({ scrollTop: $(".invalid, .error:not(:empty)").first().offset().top - 80 }, 300);
      return;
    }

    const $btn = $("#submitBtn").prop("disabled", true).text("Submitting...");

    $.ajax({
      url: "index.php",
      type: "POST",
      data: $(this).serialize(),
      dataType: "json"
    })
    .done(function (res) {
      if (res.success) {
        $("#regForm").slideUp(300);
        $("#result").html(res.html).hide().removeClass("hidden").fadeIn(500);
        $("html, body").animate({ scrollTop: 0 }, 300);
      } else {
        const list = res.errors.map(e => `<li>${e}</li>`).join("");
        $("#result").html(`<div class="server-errors"><strong>Please fix the following:</strong><ul>${list}</ul></div>`)
                    .removeClass("hidden").show();
      }
    })
    .fail(function () {
      $("#result").html(`<div class="server-errors">Could not reach the server. Run this file with PHP: php -S localhost:8000</div>`)
                  .removeClass("hidden").show();
    })
    .always(function () { $btn.prop("disabled", false).text("Register"); });
  });

  // clear styles on reset
  $("#regForm").on("reset", function () {
    $(this).find(".invalid, .valid").removeClass("invalid valid");
    $(this).find(".error").text("");
    $("#result").addClass("hidden").empty();
  });

  // buttons inside the result card (rendered by PHP)
  $("#result").on("click", "#printBtn", () => window.print());
  $("#result").on("click", "#newBtn", function () {
    $("#result").fadeOut(200, function () { $(this).addClass("hidden").empty(); });
    $("#regForm")[0].reset();
    $("#regForm").slideDown(300);
  });
});
</script>
</body>
</html>
