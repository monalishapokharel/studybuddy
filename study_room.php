<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$group_id = intval($_GET['group_id'] ?? 0);
$current_user_id = $_SESSION['user_id'];

// Get group info (privacy, invite_code, created_by)
$stmt = $conn->prepare("SELECT group_name, description, privacy, invite_code, created_by FROM groups WHERE group_id = ?");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$groupInfo = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$groupInfo) {
    die("Group not found.");
}

// Confirm current user is a member and find their role
$stmt = $conn->prepare("SELECT role FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $current_user_id);
$stmt->execute();
$myRoleRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$myRoleRow) {
    die("You are not a member of this group.");
}
$isAdmin = $myRoleRow['role'] === 'admin';
$isCreator = (int)$groupInfo['created_by'] === (int)$current_user_id;

// Get group members, admins first
$stmt = $conn->prepare("
    SELECT u.user_id, u.first_name, u.last_name, u.avatar, u.nickname, gm.role
    FROM group_members gm
    JOIN users u ON gm.user_id = u.user_id
    WHERE gm.group_id = ?
    ORDER BY (gm.role = 'admin') DESC, u.first_name
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Current user's own avatar/name for the composer area
$stmt = $conn->prepare("SELECT first_name, last_name, avatar FROM users WHERE user_id = ?");
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$currentUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

$currentUserAvatar = !empty($currentUser['avatar']) ? $currentUser['avatar'] : 'uploads/default.png';
$currentUserName = trim($currentUser['first_name'] . ' ' . $currentUser['last_name']);

// Build a reliable absolute base URL server-side (don't rely on client-side JS to guess it)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'); // behind a proxy (Cloud Run, hosting CDNs)
$protocol = $isHttps ? 'https' : 'http';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$siteBaseUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . $scriptDir . '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($groupInfo['group_name']) ?> - Group Chat</title>
  <link rel="stylesheet" href="study_room.css?v=4" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://8x8.vc/vpaas-magic-cookie-b305ca886a8e4ab5aeb08d844fb08cf8/external_api.js"></script>
    <link rel="stylesheet" href="theme.css?v=2">
    <link rel="stylesheet" href="mobile.css?v=9">
</head>
<body>

<div class="chat-app">

  <!-- SIDEBAR: Group info + members -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <a href="dashboard.php" class="back-icon" title="Back to Dashboard">←</a>
      <div class="group-title">
        <h2><?= htmlspecialchars($groupInfo['group_name']) ?></h2>
        <div class="group-meta">
          <span class="member-count"><?= count($members) ?> member<?= count($members) != 1 ? 's' : '' ?></span>
          <span class="privacy-chip"><?= ucfirst($groupInfo['privacy']) ?></span>
        </div>
      </div>
      <button class="members-toggle" type="button" onclick="document.body.classList.toggle('show-members')" aria-label="Show members">👥 <?= count($members) ?></button>
      <?php if ($isAdmin): ?>
        <button class="settings-gear-btn" onclick="openSettingsModal()" title="Group Settings">⚙</button>
      <?php endif; ?>
    </div>

    <?php if (!empty($groupInfo['description'])): ?>
      <p class="group-desc"><?= htmlspecialchars($groupInfo['description']) ?></p>
    <?php endif; ?>

    <div class="action-row">
      <button class="action-btn" onclick="startVideoCall()"><span class="action-icon">🎥</span>Video Call</button>
      <button class="action-btn" onclick="openFilesPanel()"><span class="action-icon">📁</span>Files</button>
    </div>

    <div class="members-section">
      <h3>Members</h3>
      <div class="members-list">
        <?php foreach ($members as $member):
          $isMemberCreator = ((int)$member['user_id'] === (int)$groupInfo['created_by']);
          $isSelf = ((int)$member['user_id'] === (int)$current_user_id);
          $canManage = $isAdmin && !$isMemberCreator && !$isSelf;
          $memberFullName = trim($member['first_name'] . ' ' . $member['last_name']);
        ?>
          <div class="member-item" data-user-id="<?= (int)$member['user_id'] ?>">
            <img src="<?= htmlspecialchars(!empty($member['avatar']) ? $member['avatar'] : 'uploads/default.png') ?>"
                 alt="avatar" class="member-avatar"
                 onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 120 120%27%3E%3Ccircle cx=%2760%27 cy=%2760%27 r=%2760%27 fill=%27%23e8ddd0%27/%3E%3Ccircle cx=%2760%27 cy=%2745%27 r=%2722%27 fill=%27%23b8a191%27/%3E%3Cpath d=%27M20 106c5-25 30-38 40-38s35 13 40 38%27 fill=%27%23b8a191%27/%3E%3C/svg%3E';">
            <div class="member-info">
              <div class="member-name-row">
                <span class="member-name"><?= htmlspecialchars($memberFullName) ?><?= $isSelf ? ' (You)' : '' ?></span>
                <?php if ($member['role'] === 'admin'): ?>
                  <span class="admin-badge">Admin</span>
                <?php endif; ?>
              </div>
              <?php if (!empty($member['nickname'])): ?>
                <span class="member-nickname">@<?= htmlspecialchars($member['nickname']) ?></span>
              <?php endif; ?>
            </div>

            <?php if ($canManage): ?>
              <div class="member-menu-wrap">
                <button class="member-menu-btn" onclick="toggleMemberMenu(this)" title="Manage member">⋮</button>
                <div class="member-menu">
                  <?php if ($member['role'] === 'admin'): ?>
                    <button onclick="setRole(<?= (int)$member['user_id'] ?>, 'member')">Remove Admin</button>
                  <?php else: ?>
                    <button onclick="setRole(<?= (int)$member['user_id'] ?>, 'admin')">Make Admin</button>
                  <?php endif; ?>
                  <button class="danger" onclick="removeMember(<?= (int)$member['user_id'] ?>, '<?= addslashes($memberFullName) ?>')">Remove from Group</button>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if (!$isCreator): ?>
        <button class="leave-btn" onclick="leaveGroup()">🚪 Leave Group</button>
      <?php endif; ?>
    </div>
  </aside>

  <!-- MAIN CHAT -->
  <main class="chat-main">
    <div id="chat-box" class="chat-box"></div>

    <div class="composer-row">
    <form id="uploadForm" enctype="multipart/form-data" class="upload-bar">
      <label class="file-label" title="Attach a file">
        📎
        <input type="file" name="file" required hidden>
      </label>
      <span class="file-name-preview"></span>
      <button type="submit" class="upload-btn">Upload</button>
    </form>

    <div class="composer">
      <img src="<?= htmlspecialchars($currentUserAvatar) ?>" 
     alt="you" 
     class="composer-avatar"
     onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 120 120%27%3E%3Ccircle cx=%2760%27 cy=%2760%27 r=%2760%27 fill=%27%23e8ddd0%27/%3E%3Ccircle cx=%2760%27 cy=%2745%27 r=%2722%27 fill=%27%23b8a191%27/%3E%3Cpath d=%27M20 106c5-25 30-38 40-38s35 13 40 38%27 fill=%27%23b8a191%27/%3E%3C/svg%3E';">
      <input type="text" id="message" placeholder="Type a message..." autocomplete="off" />
      <button onclick="sendMessage()" class="send-btn">Send</button>
    </div>
    </div>
  </main>

</div>

<!-- Video Call Modal -->
<div id="video-call-modal" class="video-modal">
  <button onclick="closeVideoCall()" class="video-close-btn">✕ Close</button>
  <div id="jaas-container" class="jaas-container"></div>
</div>

<!-- Group Settings Modal (privacy + invite link, admins only) -->
<?php if ($isAdmin): ?>
<div id="settings-modal" class="modal-overlay">
  <div class="modal-box">
    <button class="modal-close" onclick="closeSettingsModal()">✕</button>
    <h3>Group Settings</h3>

    <div class="settings-row">
      <div class="settings-row-text">
        <span class="settings-label">Group Privacy</span>
        <span class="settings-sub" id="privacy-label"><?= ucfirst($groupInfo['privacy']) ?></span>
      </div>
      <label class="switch">
        <input type="checkbox" id="privacy-switch" <?= $groupInfo['privacy'] === 'public' ? 'checked' : '' ?> onchange="togglePrivacy()">
        <span class="slider"></span>
      </label>
    </div>

    <hr class="modal-divider">

    <div class="settings-block">
      <span class="settings-label">Invite Link</span>
      <p class="settings-hint">Anyone with this link can join the group.</p>
      <div class="invite-link-row">
        <input type="text" id="invite-link-input" readonly>
        <button onclick="copyInviteLink()">Copy</button>
      </div>
      <button class="regen-btn" onclick="regenerateInvite()">Generate New Link</button>
      <p class="invite-note">Generating a new link invalidates the old one.</p>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Shared Files Modal -->
<div id="files-modal" class="modal-overlay">
  <div class="modal-box">
    <button class="modal-close" onclick="closeFilesPanel()">✕</button>
    <h3>Shared Files</h3>
    <div id="files-list" class="files-list"><p class="files-empty">Loading...</p></div>
  </div>
</div>

<script>
const groupId = <?= (int) $group_id ?>;
const currentUserId = <?= json_encode($current_user_id) ?>;
const currentUserName = <?= json_encode($currentUserName) ?>;
const isAdmin = <?= json_encode($isAdmin) ?>;
const siteBaseUrl = <?= json_encode($siteBaseUrl) ?>;
let inviteCode = <?= json_encode($groupInfo['invite_code'] ?? '') ?>;
const chatBox = document.getElementById("chat-box");

const DEFAULT_AVATAR = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 120'%3E%3Ccircle cx='60' cy='60' r='60' fill='%23e8ddd0'/%3E%3Ccircle cx='60' cy='45' r='22' fill='%23b8a191'/%3E%3Cpath d='M20 106c5-25 30-38 40-38s35 13 40 38' fill='%23b8a191'/%3E%3C/svg%3E";

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

// A file message is ONLY the exact link format upload_file.php writes.
// Anything else is treated as plain text, so typed HTML can never run.
const FILE_MSG = /^<a href='(uploads\/[A-Za-z0-9_.-]+)' target='_blank'>📎 ([^<>]*)<\/a>$/u;

function fileBubble(message) {
  const m = message.match(FILE_MSG);
  if (!m) return null;
  // The name was escaped on the server; decode it, then escape it again ourselves
  const tmp = document.createElement('textarea');
  tmp.innerHTML = m[2];
  return `<a href="${escapeHtml(m[1])}" target="_blank" rel="noopener">📎 ${escapeHtml(tmp.value)}</a>`;
}

// Times come from the server in UTC; show them in the viewer's own timezone.
function timeAgo(dateStr) {
  const date = new Date(String(dateStr).replace(' ', 'T') + 'Z');
  if (isNaN(date)) return '';
  const time = date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
  const today = new Date();
  const yesterday = new Date(); yesterday.setDate(today.getDate() - 1);
  if (date.toDateString() === today.toDateString()) return 'Today, ' + time;
  if (date.toDateString() === yesterday.toDateString()) return 'Yesterday, ' + time;
  const sameYear = date.getFullYear() === today.getFullYear();
  return date.toLocaleDateString([], sameYear ? { month: 'short', day: 'numeric' } : { month: 'short', day: 'numeric', year: 'numeric' }) + ', ' + time;
}

let lastRenderedCount = 0;

function fetchMessages() {
  fetch("fetch_messages.php?group_id=" + groupId)
    .then(res => res.json())
    .then(data => {
      if (data.length === lastRenderedCount) return;
      lastRenderedCount = data.length;

      chatBox.innerHTML = '';
      let lastSenderId = null;

      data.forEach(msg => {
        const isOwn = parseInt(msg.user_id) === currentUserId;
        const fullName = `${msg.first_name} ${msg.last_name}`;
        const fileHtml = fileBubble(msg.message);
        const groupedWithPrevious = lastSenderId === msg.user_id;

        const row = document.createElement("div");
        row.className = `message-row ${isOwn ? 'own' : 'other'}`;

        const avatarHtml = !isOwn && !groupedWithPrevious
          ? `<img src="${escapeHtml(msg.avatar || DEFAULT_AVATAR)}" class="msg-avatar" alt="" onerror="this.onerror=null;this.src=DEFAULT_AVATAR">`
          : `<div class="msg-avatar-spacer"></div>`;

        const nameHtml = !isOwn && !groupedWithPrevious
          ? `<div class="msg-sender">${escapeHtml(fullName)}</div>`
          : '';

        const bubbleContent = fileHtml ?? escapeHtml(msg.message);

        row.innerHTML = `
          ${!isOwn ? avatarHtml : ''}
          <div class="msg-content">
            ${nameHtml}
            <div class="msg-bubble">${bubbleContent}</div>
            <div class="msg-time">${timeAgo(msg.sent_at)}</div>
          </div>
          ${isOwn ? avatarHtml : ''}
        `;

        chatBox.appendChild(row);
        lastSenderId = msg.user_id;
      });

      chatBox.scrollTop = chatBox.scrollHeight;
    });
}

function sendMessage() {
  const input = document.getElementById("message");
  const message = input.value.trim();
  if (!message) return;

  fetch("send_message.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: `group_id=${groupId}&message=${encodeURIComponent(message)}`
  }).then(res => res.text())
    .then(() => {
      input.value = "";
      lastRenderedCount = -1;
      fetchMessages();
    });
}

document.getElementById("message").addEventListener("keydown", function (e) {
  if (e.key === "Enter") {
    e.preventDefault();
    sendMessage();
  }
});

// File upload
const fileInput = document.querySelector('#uploadForm input[type="file"]');
const fileNamePreview = document.querySelector('.file-name-preview');

fileInput.addEventListener('change', function () {
  if (this.files.length && window.matchMedia('(max-width: 760px)').matches) {
    setTimeout(() => document.getElementById('uploadForm').requestSubmit(), 0);
  }
  fileNamePreview.textContent = this.files.length ? this.files[0].name : '';
});

document.getElementById("uploadForm").addEventListener("submit", function (e) {
  e.preventDefault();
  const formData = new FormData(this);
  formData.append("group_id", groupId);

  fetch("upload_file.php", {
    method: "POST",
    body: formData
  })
    .then(res => res.text())
    .then(msg => {
      fileNamePreview.textContent = '';
      fileInput.value = '';
      lastRenderedCount = -1;
      fetchMessages();
    });
});

// Video Call
function startVideoCall() {
  document.getElementById("video-call-modal").style.display = "block";

  const api = new JitsiMeetExternalAPI("8x8.vc", {
    roomName: `vpaas-magic-cookie-b305ca886a8e4ab5aeb08d844fb08cf8/${groupId}`,
    parentNode: document.querySelector('#jaas-container'),
    width: "100%",
    height: "100%",
    userInfo: { displayName: currentUserName || "Guest" },
    configOverwrite: { startWithAudioMuted: true, startWithVideoMuted: false },
    interfaceConfigOverwrite: { SHOW_JITSI_WATERMARK: false }
  });
}

function closeVideoCall() {
  document.getElementById("video-call-modal").style.display = "none";
  document.getElementById("jaas-container").innerHTML = "";
}

// ===== Settings modal (privacy + invite link) =====
function buildInviteLink(code) {
  return `${siteBaseUrl}join_group.php?code=${code}`;
}

function openSettingsModal() {
  document.getElementById('settings-modal').style.display = 'flex';
  if (!inviteCode) {
    // No invite link exists yet for this group — create one automatically
    regenerateInvite();
  } else {
    document.getElementById('invite-link-input').value = buildInviteLink(inviteCode);
  }
}
function closeSettingsModal() {
  document.getElementById('settings-modal').style.display = 'none';
}

function copyInviteLink() {
  const input = document.getElementById('invite-link-input');
  if (!input.value) return;
  input.select();
  navigator.clipboard.writeText(input.value).then(() => {
    alert('Invite link copied!');
  }).catch(() => {
    document.execCommand('copy');
    alert('Invite link copied!');
  });
}

function regenerateInvite() {
  fetch('group_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=generate_invite&group_id=${groupId}`
  }).then(res => res.json()).then(data => {
    if (data.success) {
      inviteCode = data.invite_code;
      document.getElementById('invite-link-input').value = buildInviteLink(inviteCode);
    } else {
      alert(data.error || 'Failed to generate invite link');
    }
  }).catch(() => alert('Could not reach the server to generate an invite link.'));
}

function togglePrivacy() {
  const checkbox = document.getElementById('privacy-switch');
  fetch('group_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=toggle_privacy&group_id=${groupId}`
  }).then(res => res.json()).then(data => {
    if (data.success) {
      document.getElementById('privacy-label').textContent =
        data.privacy.charAt(0).toUpperCase() + data.privacy.slice(1);
      document.querySelector('.privacy-chip').textContent =
        data.privacy.charAt(0).toUpperCase() + data.privacy.slice(1);
    } else {
      alert(data.error || 'Failed to update privacy');
      checkbox.checked = !checkbox.checked;
    }
  });
}

// ===== Member management =====
function toggleMemberMenu(btn) {
  const thisMenu = btn.nextElementSibling;
  document.querySelectorAll('.member-menu.open').forEach(m => {
    if (m !== thisMenu) m.classList.remove('open');
  });
  thisMenu.classList.toggle('open');
}
document.addEventListener('click', function (e) {
  if (!e.target.closest('.member-menu-wrap')) {
    document.querySelectorAll('.member-menu.open').forEach(m => m.classList.remove('open'));
  }
});

function setRole(userId, role) {
  fetch('group_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=set_role&group_id=${groupId}&target_user_id=${userId}&role=${role}`
  }).then(res => res.json()).then(data => {
    if (data.success) location.reload();
    else alert(data.error || 'Action failed');
  });
}

function removeMember(userId, name) {
  if (!confirm(`Remove ${name} from the group?`)) return;
  fetch('group_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=remove_member&group_id=${groupId}&target_user_id=${userId}`
  }).then(res => res.json()).then(data => {
    if (data.success) location.reload();
    else alert(data.error || 'Action failed');
  });
}

function leaveGroup() {
  if (!confirm('Leave this group?')) return;
  fetch('group_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=leave_group&group_id=${groupId}`
  }).then(res => res.json()).then(data => {
    if (data.success) window.location.href = 'dashboard.php';
    else alert(data.error || 'Action failed');
  });
}

// ===== Shared files panel =====
function openFilesPanel() {
  document.getElementById('files-modal').style.display = 'flex';
  const list = document.getElementById('files-list');
  list.innerHTML = '<p class="files-empty">Loading...</p>';

  fetch(`get_shared_files.php?group_id=${groupId}`)
    .then(res => res.json())
    .then(files => {
      if (!files.length) {
        list.innerHTML = '<p class="files-empty">No files have been shared yet.</p>';
        return;
      }
      list.innerHTML = files.map(f => `
        <div class="file-item">
          <span class="file-icon">📄</span>
          <div class="file-meta">
            <a href="${escapeHtml(f.url)}" target="_blank" rel="noopener">${escapeHtml(f.filename)}</a>
            <span class="file-sub">${escapeHtml(f.sender)} · ${timeAgo(f.sent_at)}</span>
          </div>
        </div>
      `).join('');
    })
    .catch(() => {
      list.innerHTML = '<p class="files-empty">Could not load shared files.</p>';
    });
}
function closeFilesPanel() {
  document.getElementById('files-modal').style.display = 'none';
}

// Check for new messages every 4 seconds, but only while this tab is visible
setInterval(() => { if (!document.hidden) fetchMessages(); }, 4000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) fetchMessages(); });
fetchMessages();
</script>

<script>
document.addEventListener('click', function (e) {
  if (!document.body.classList.contains('show-members')) return;
  if (e.target.closest('.members-section') || e.target.closest('.members-toggle')) return;
  document.body.classList.remove('show-members');
});
</script>
</body>
</html>