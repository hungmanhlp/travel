  </main>

  <footer class="site-footer py-5">
    <div class="container">
      <div class="row g-4">
        <div class="col-md-5">
          <h5 class="text-uppercase"><?= e(APP_NAME) ?></h5>
          <p class="text-muted">Cộng đồng yêu du lịch, review điểm đến, chia sẻ kinh nghiệm thực tế mỗi ngày.</p>
          <small>© <?= date('Y') ?> TravelNews Magazine.</small>
        </div>
        <div class="col-md-4">
          <h6 class="mb-2">Đăng ký bản tin</h6>
          <form class="newsletter" onsubmit="return false;">
            <input type="email" placeholder="Email của bạn">
            <button type="button" data-newsletter>Đăng ký</button>
          </form>
          <small class="text-muted">Nhận lịch trình mẫu, deal resort và ưu đãi flight.</small>
        </div>
        <div class="col-md-3">
          <h6 class="mb-2">Kết nối</h6>
          <div class="d-flex gap-3 social-links">
            <a href="#"><i class="bi bi-facebook"></i></a>
            <a href="#"><i class="bi bi-youtube"></i></a>
            <a href="#"><i class="bi bi-instagram"></i></a>
            <a href="#"><i class="bi bi-tiktok"></i></a>
          </div>
        </div>
      </div>
    </div>
  </footer>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= asset('js/media.js') ?>"></script>
  <script src="<?= asset('js/app.js') ?>"></script>

<?php
$chatUser = $_SESSION['user'] ?? null;
$chatUserId = (int)($chatUser['id'] ?? 0);
if ($chatUser):
  $chatUserName = trim($chatUser['nickname'] ?? ($chatUser['name'] ?? ''));
  $welcomeText = $chatUserName
    ? "Xin chào {$chatUserName}! Mình là trợ lý du lịch TravelNews, sẵn sàng gợi ý điểm đến, mẹo lịch trình."
    : "Xin chào! Mình là trợ lý du lịch TravelNews, sẵn sàng gợi ý điểm đến, mẹo lịch trình.";
?>
<button type="button" class="chatbot-btn travel" id="chatbotToggle" aria-label="Mở chatbot du lịch">
  <span class="chatbot-btn-icon" aria-hidden="true">
    <i class="bi bi-chat-dots-fill"></i>
  </span>
  <span class="visually-hidden">Chatbot</span>
</button>
<div class="chatbot-popup" id="chatbotPopup" aria-live="polite" aria-hidden="true">
  <div class="chatbot-header">
    <div>
      <div class="chatbot-title">Trợ lý du lịch</div>
      <div class="chatbot-status text-white-50">Luôn sẵn sàng hỗ trợ</div>
    </div>
    <div class="chatbot-actions">
      <button type="button" class="chatbot-icon-btn" id="chatbotClear" title="Xóa lịch sử" aria-label="Xóa lịch sử chat">
        <span class="chatbot-icon-trash" aria-hidden="true"></span>
      </button>
      <button type="button" class="chatbot-icon-btn" id="chatbotClose" aria-label="Đóng">&times;</button>
    </div>
  </div>
  <div class="chatbot-body" id="chatbotBody"></div>
  <div class="chatbot-input">
    <input type="text" id="chatbotInput" placeholder="Bạn muốn đi đâu, cần gợi ý gì?">
    <button type="button" id="chatbotSend">Gửi</button>
  </div>
</div>
<script>
(function(){
  var btn = document.getElementById('chatbotToggle');
  var popup = document.getElementById('chatbotPopup');
  var closeBtn = document.getElementById('chatbotClose');
  var clearBtn = document.getElementById('chatbotClear');
  var bodyEl = document.getElementById('chatbotBody');
  var inputEl = document.getElementById('chatbotInput');
  var sendBtn = document.getElementById('chatbotSend');
  if(!btn || !popup || !bodyEl) return;

  var userId = <?= $chatUserId; ?>;
  var STORAGE_KEY = 'chatbot_history_v1_user_' + (userId || 'guest');
  var ENDPOINT = '<?= url('/api/chatbot'); ?>';
  var WELCOME_TEXT = <?= json_encode($welcomeText, JSON_UNESCAPED_UNICODE); ?>;
  var history = [];

  try {
    var stored = localStorage.getItem(STORAGE_KEY);
    history = stored ? JSON.parse(stored) : [];
  } catch (err) { history = []; }

  if(history.length === 0){
    appendMsg(WELCOME_TEXT, 'bot', false, false);
  } else {
    history.forEach(function(msg){ appendMsg(msg.text, msg.role, false, false); });
  }

  function persist(){
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(history)); } catch (err) {}
  }
  function openPopup(){
    popup.classList.add('is-open'); btn.classList.add('is-open'); popup.setAttribute('aria-hidden','false');
    setTimeout(function(){ inputEl.focus(); }, 180);
  }
  function closePopup(){
    popup.classList.remove('is-open'); btn.classList.remove('is-open'); popup.setAttribute('aria-hidden','true');
  }
  btn.addEventListener('click', function(){ popup.classList.contains('is-open') ? closePopup() : openPopup(); });
  closeBtn?.addEventListener('click', closePopup);
  clearBtn?.addEventListener('click', function(){
    history = []; localStorage.removeItem(STORAGE_KEY); bodyEl.innerHTML=''; appendMsg(WELCOME_TEXT,'bot',false);
  });
  sendBtn?.addEventListener('click', sendMessage);
  inputEl?.addEventListener('keydown', function(ev){ if(ev.key === 'Enter'){ ev.preventDefault(); sendMessage(); } });

  function appendMsg(text, role, shouldPersist, animate){
    if (shouldPersist === undefined) shouldPersist = true;
    if (animate === undefined) animate = true;
    var div = document.createElement('div');
    div.className = 'chatbot-msg ' + role;
    div.textContent = text;
    bodyEl.appendChild(div);
    bodyEl.scrollTop = bodyEl.scrollHeight;
    if(animate){
      div.classList.add('msg-enter');
      div.addEventListener('animationend', function(){ div.classList.remove('msg-enter'); }, { once: true });
    }
    if(shouldPersist){
      history.push({text:text, role:role});
      while(history.length > 50) history.shift();
      persist();
    }
  }

  function sendMessage(){
    var text = (inputEl.value || '').trim();
    if(!text) return;
    appendMsg(text,'me',true);
    inputEl.value='';
    fetch(ENDPOINT, {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({message:text})
    }).then(res=>res.json()).then(function(data){
      appendMsg(data.reply || 'Xin lỗi, mình chưa có câu trả lời.', 'bot', true);
    }).catch(function(){
      appendMsg('Không gửi được tin nhắn, hãy thử lại.', 'bot', true);
    });
  }
})();
</script>
<?php endif; ?>

<?php
$flashKeys = [
  'flash_ok'         => 'success',
  'flash_err'        => 'danger',
  'flash_ok_change'  => 'success',
  'flash_err_change' => 'danger',
  'register_success' => 'success',
  'register_error'   => 'danger',
];
$toastQueue = [];
foreach ($flashKeys as $key => $type) {
  if (!empty($_SESSION[$key])) {
    $toastQueue[] = ['type' => $type, 'message' => $_SESSION[$key]];
    unset($_SESSION[$key]);
  }
}
?>
<?php if (!empty($toastQueue)): ?>
<style>
  #toast-stack {
    position: fixed;
    top: 18px;
    right: 18px;
    z-index: 2400;
    display: flex;
    flex-direction: column;
    gap: 12px;
    pointer-events: none;
  }
  .toast-pro {
    min-width: 260px;
    max-width: 420px;
    padding: 12px 14px;
    border-radius: 14px;
    color: #fff;
    box-shadow: 0 18px 45px rgba(0,0,0,0.32);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.12);
    opacity: 0;
    transform: translateY(-8px);
    transition: opacity .3s ease, transform .3s ease;
    pointer-events: auto;
    position: relative;
    overflow: hidden;
  }
  .toast-pro::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.1), transparent 55%);
    opacity: 0;
    transition: opacity .3s ease;
  }
  .toast-pro:hover::after { opacity: .6; }
  .toast-pro.success { background: linear-gradient(135deg,#22c55e,#16a34a); }
  .toast-pro.danger  { background: linear-gradient(135deg,#ef4444,#b91c1c); }
  .toast-pro.info    { background: linear-gradient(135deg,#3b82f6,#2563eb); }
</style>
<script>
(function(){
  const queue = <?= json_encode($toastQueue, JSON_UNESCAPED_UNICODE); ?>;
  if (!queue.length) return;
  let wrap = document.getElementById('toast-stack');
  if (!wrap) {
    wrap = document.createElement('div');
    wrap.id = 'toast-stack';
    document.body.appendChild(wrap);
  }
  const showToast = (msg, type='info') => {
    const box = document.createElement('div');
    box.className = `toast-pro ${type}`;
    box.textContent = msg;
    wrap.appendChild(box);
    requestAnimationFrame(()=>{ box.style.opacity = '1'; box.style.transform='translateY(0)'; });
    setTimeout(()=>{
      box.style.opacity = '0';
      box.style.transform = 'translateY(-8px)';
      setTimeout(()=> box.remove(), 280);
    }, 2600);
  };
  queue.forEach(t => showToast(t.message, t.type));
})();
</script>
<?php endif; ?>
</body>
</html>
