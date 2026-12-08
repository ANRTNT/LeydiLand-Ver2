<div class="auth-split">
  <div class="auth-panel">
    <span class="pdp-eyebrow en-font" dir="ltr">WELCOME TO YOUR MOVEMENT</span>
    <h1 class="page-title">به لیدیلند۸۶۶ خوش آمدی</h1>
    <p class="page-desc">برای ورود یا ساخت حساب کاربری، شماره موبایل خود را وارد کن تا کد ۶ رقمی پیامک شود.</p>

    <div id="otpFeedback" class="alert" style="display:none" aria-live="polite"></div>

    <!-- Step 1: Enter Mobile -->
    <form id="otpStep1Form">
      <div class="field" style="margin-bottom:16px">
        <label for="otpMobileInput">شماره موبایل</label>
        <input type="tel" id="otpMobileInput" name="mobile" dir="ltr" autocomplete="tel" placeholder="09123456789" required>
      </div>
      <button type="submit" id="sendOtpBtn" class="btn btn-dark btn-full">دریافت کد تایید پیامکی ←</button>
    </form>

    <!-- Step 2: 6-Digit SMS OTP -->
    <form id="otpStep2Form" style="display:none">
      <div style="font-size:13px;margin-bottom:6px">
        کد ۶ رقمی ارسال‌شده به <strong id="otpMobileDisplay" dir="ltr"></strong> را وارد کنید:
        <button type="button" onclick="resetToStep1()" style="background:none;border:0;text-decoration:underline;font-size:12px;color:var(--ink-secondary)">تغییر شماره</button>
      </div>

      <div class="otp-row" id="otpBoxesWrap">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="رقم ۱ کد تایید" autocomplete="one-time-code">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="رقم ۲ کد تایید">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="رقم ۳ کد تایید">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="رقم ۴ کد تایید">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="رقم ۵ کد تایید">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" aria-label="رقم ۶ کد تایید">
      </div>

      <button type="submit" id="verifyOtpBtn" class="btn btn-dark btn-full">تایید کد و ورود</button>

      <div style="text-align:center;margin-top:14px;font-size:12px" class="muted">
        <span id="otpCountdownWrap">ارسال مجدد تا <strong id="otpCountdown" style="font-variant-numeric:tabular-nums">۱۲۰</strong> ثانیه دیگر</span>
        <button type="button" id="resendOtpBtn" onclick="resendOtp()" style="display:none;background:none;border:0;color:var(--ink);font-weight:700;text-decoration:underline">ارسال مجدد کد تایید</button>
      </div>
    </form>

    <!-- Step 3: New User Name Completion -->
    <form id="otpStep3Form" style="display:none">
      <h2 style="margin-top:0;font-size:17px">تکمیل پروفایل مشتری جدید</h2>
      <div class="field" style="margin-bottom:14px">
        <label for="newUserName">نام و نام خانوادگی *</label>
        <input type="text" id="newUserName" name="full_name" required autocomplete="name" placeholder="مثال: نیلوفر کریمی…">
      </div>
      <div class="field" style="margin-bottom:18px">
        <label for="newUserCity">شهر (اختیاری)</label>
        <input type="text" id="newUserCity" name="city" autocomplete="address-level2" placeholder="مثال: تهران…">
      </div>
      <button type="submit" class="btn btn-dark btn-full">ثبت و ورود به حساب کاربری</button>
    </form>

    <div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--border);font-size:12px" class="muted">
      شماره تست سریع مشتری نمونه: <span dir="ltr">09121112233</span>
    </div>
  </div>

  <div class="split-media">
    <img src="/assets/images/story.jpg" alt="ورود به حساب لیدیلند۸۶۶" width="720" height="600" />
  </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const nextRedirect = <?= json_encode($next, JSON_UNESCAPED_UNICODE) ?>;
let currentMobile = '';
let countdownTimer = null;

function showFeedback(type, msg) {
  const box = document.getElementById('otpFeedback');
  box.className = 'alert alert-' + type;
  box.textContent = msg;
  box.style.display = 'block';
}

function toEn(str) {
  const fa = '۰۱۲۳۴۵۶۷۸۹';
  return str.replace(/[۰-۹]/g, c => fa.indexOf(c));
}

function startCountdown(seconds) {
  clearInterval(countdownTimer);
  let left = seconds;
  const wrap = document.getElementById('otpCountdownWrap');
  const num = document.getElementById('otpCountdown');
  const resendBtn = document.getElementById('resendOtpBtn');
  wrap.style.display = 'inline';
  resendBtn.style.display = 'none';

  const render = () => {
    num.textContent = String(left).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
  };
  render();
  countdownTimer = setInterval(() => {
    left--;
    if (left <= 0) {
      clearInterval(countdownTimer);
      wrap.style.display = 'none';
      resendBtn.style.display = 'inline';
    } else {
      render();
    }
  }, 1000);
}

async function requestOtp(mobile) {
  const fd = new FormData();
  fd.append('csrf_token', csrfToken);
  fd.append('mobile', mobile);
  const res = await fetch('/api/auth/send-otp', { method: 'POST', body: fd });
  const data = await res.json();
  if (!data.ok) {
    showFeedback('danger', data.message);
    return false;
  }
  currentMobile = mobile;
  document.getElementById('otpMobileDisplay').textContent = mobile;
  document.getElementById('otpStep1Form').style.display = 'none';
  document.getElementById('otpStep2Form').style.display = 'block';

  let msg = data.message;
  if (data.sandbox && data.demo_code) {
    msg += ' | کد پیامکی (حالت تست بدون پنل پیامک): ' + data.demo_code;
  }
  showFeedback('info', msg);
  startCountdown(data.expires_in || 120);
  document.querySelectorAll('.otp-digit')[0].focus();
  return true;
}

document.getElementById('otpStep1Form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const mobile = toEn(document.getElementById('otpMobileInput').value.trim());
  await requestOtp(mobile);
});

async function resendOtp() {
  await requestOtp(currentMobile);
}

function resetToStep1() {
  clearInterval(countdownTimer);
  document.getElementById('otpStep2Form').style.display = 'none';
  document.getElementById('otpStep1Form').style.display = 'block';
  document.getElementById('otpFeedback').style.display = 'none';
}

const otpBoxes = Array.from(document.querySelectorAll('.otp-digit'));
otpBoxes.forEach((box, idx) => {
  box.addEventListener('input', () => {
    const val = toEn(box.value).replace(/\D/g, '');
    if (val.length > 1) {
      val.split('').slice(0, 6).forEach((ch, i) => {
        if (otpBoxes[i]) otpBoxes[i].value = ch;
      });
      otpBoxes[Math.min(5, val.length - 1)].focus();
      return;
    }
    box.value = val;
    if (val && idx < otpBoxes.length - 1) {
      otpBoxes[idx + 1].focus();
    }
  });
  box.addEventListener('keydown', (e) => {
    if (e.key === 'Backspace' && !box.value && idx > 0) {
      otpBoxes[idx - 1].focus();
    }
  });
  box.addEventListener('paste', (e) => {
    e.preventDefault();
    const text = toEn((e.clipboardData || window.clipboardData).getData('text')).replace(/\D/g, '').slice(0, 6);
    text.split('').forEach((ch, i) => {
      if (otpBoxes[i]) otpBoxes[i].value = ch;
    });
    if (text.length === 6) {
      document.getElementById('otpStep2Form').dispatchEvent(new Event('submit'));
    }
  });
});

document.getElementById('otpStep2Form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const code = otpBoxes.map(b => b.value).join('');
  const fd = new FormData();
  fd.append('csrf_token', csrfToken);
  fd.append('mobile', currentMobile);
  fd.append('code', code);
  fd.append('next', nextRedirect);
  const res = await fetch('/api/auth/verify-otp', { method: 'POST', body: fd });
  const data = await res.json();
  if (!data.ok) {
    showFeedback('danger', data.message);
    return;
  }
  if (data.is_new_user) {
    document.getElementById('otpStep2Form').style.display = 'none';
    document.getElementById('otpStep3Form').style.display = 'block';
    showFeedback('success', 'شماره شما تایید شد. نام خود را وارد کنید.');
  } else {
    window.location.href = data.redirect || '/account';
  }
});

document.getElementById('otpStep3Form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData();
  fd.append('csrf_token', csrfToken);
  fd.append('full_name', document.getElementById('newUserName').value);
  fd.append('city', document.getElementById('newUserCity').value);
  fd.append('next', nextRedirect);
  const res = await fetch('/api/auth/complete-profile', { method: 'POST', body: fd });
  const data = await res.json();
  if (!data.ok) {
    showFeedback('danger', data.message);
    return;
  }
  window.location.href = data.redirect || '/account';
});
</script>
