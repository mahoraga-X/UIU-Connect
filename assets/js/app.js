// 3-Mode Theme Menu (system | light | dark) triggered by compact round button
const themeDropdown = document.getElementById('theme-dropdown');
const themeMenuBtn = document.getElementById('theme-menu-btn');
const themeMenu = document.getElementById('theme-menu');
const themeChoiceBtns = document.querySelectorAll('[data-theme-choice]');
const themeColorMeta = document.querySelector('meta[name="theme-color"]');
const darkMediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
const THEME_MODES = ['system', 'light', 'dark'];
const THEME_LABELS = {
  system: 'System',
  light: 'Light mode',
  dark: 'Dark mode',
};

function applyThemePref(pref) {
  const validPref = THEME_MODES.includes(pref) ? pref : 'system';
  const resolved = validPref === 'dark' || (validPref === 'system' && darkMediaQuery && darkMediaQuery.matches) ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme-pref', validPref);
  document.documentElement.setAttribute('data-theme', resolved);
  if (themeColorMeta) {
    themeColorMeta.setAttribute('content', resolved === 'dark' ? '#0D1113' : '#F7F8FC');
  }
  if (themeMenuBtn) {
    const label = `Theme: ${THEME_LABELS[validPref]} (click to choose)`;
    themeMenuBtn.title = label;
    themeMenuBtn.setAttribute('aria-label', label);
  }
  document.querySelectorAll('[data-theme-choice]').forEach((btn) => {
    btn.setAttribute('aria-checked', btn.dataset.themeChoice === validPref ? 'true' : 'false');
  });
  try {
    localStorage.setItem('uiu-connect-theme', validPref);
  } catch (_) {}
}

document.querySelectorAll('[data-theme-choice]').forEach((btn) => {
  btn.addEventListener('click', () => {
    applyThemePref(btn.dataset.themeChoice);
    if (themeMenu) themeMenu.hidden = true;
    if (themeMenuBtn) themeMenuBtn.setAttribute('aria-expanded', 'false');
  });
});

if (darkMediaQuery && darkMediaQuery.addEventListener) {
  darkMediaQuery.addEventListener('change', () => {
    const currentPref = document.documentElement.getAttribute('data-theme-pref') || 'system';
    if (currentPref === 'system') applyThemePref('system');
  });
}

applyThemePref(document.documentElement.getAttribute('data-theme-pref') || 'system');

if (themeMenuBtn && themeMenu) {
  const closeThemeMenu = () => {
    themeMenu.hidden = true;
    themeMenuBtn.setAttribute('aria-expanded', 'false');
  };

  themeMenuBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = themeMenu.hidden;
    themeMenu.hidden = !open;
    themeMenuBtn.setAttribute('aria-expanded', String(open));
  });

  document.addEventListener('click', (e) => {
    if (!themeMenu.hidden && themeDropdown && !themeDropdown.contains(e.target)) {
      closeThemeMenu();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !themeMenu.hidden) {
      closeThemeMenu();
      themeMenuBtn.focus();
    }
  });
}

// ---------------------------------------------------------------------------
// User Account Menu (View Profile, Settings & Privacy, Help, Report, Display, Logout)
// ---------------------------------------------------------------------------
(() => {
  const wrap = document.getElementById('user-menu-dropdown');
  const btn = document.getElementById('user-menu-btn');
  const panel = document.getElementById('user-menu-panel');
  const mainView = document.getElementById('user-menu-main');
  const displayView = document.getElementById('user-menu-display');
  const openDisplayBtn = document.getElementById('user-open-display-btn');
  const backDisplayBtn = document.getElementById('user-display-back');
  const motionCheckbox = document.getElementById('a11y-reduce-motion');
  const problemModal = document.getElementById('problem-report-modal');
  const problemUrlInput = document.getElementById('problem-report-url');

  if (motionCheckbox) {
    try {
      motionCheckbox.checked = localStorage.getItem('uiu-connect-reduce-motion') === '1';
    } catch (_) {}
    motionCheckbox.addEventListener('change', () => {
      const on = motionCheckbox.checked;
      document.documentElement.setAttribute('data-reduce-motion', on ? 'true' : 'false');
      try {
        localStorage.setItem('uiu-connect-reduce-motion', on ? '1' : '0');
      } catch (_) {}
    });
  }

  const closeUserMenu = () => {
    if (!panel || !btn) return;
    panel.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    btn.classList.remove('is-open');
    if (mainView) mainView.hidden = false;
    if (displayView) displayView.hidden = true;
  };

  const openProblemModal = () => {
    closeUserMenu();
    if (!problemModal) return;
    if (problemUrlInput) problemUrlInput.value = window.location.href;
    problemModal.hidden = false;
    const ta = problemModal.querySelector('textarea');
    if (ta) ta.focus();
  };

  const closeProblemModal = () => {
    if (problemModal) problemModal.hidden = true;
  };

  if (wrap && btn && panel) {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = panel.hidden;
      const np = document.getElementById('notif-panel');
      const nb = document.getElementById('notif-bell-btn');
      if (willOpen && np && !np.hidden) {
        np.hidden = true;
        if (nb) {
          nb.setAttribute('aria-expanded', 'false');
          nb.classList.remove('is-open');
        }
      }
      if (willOpen) {
        if (mainView) mainView.hidden = false;
        if (displayView) displayView.hidden = true;
        const navEl = document.querySelector('.topbar nav');
        const toggleEl = document.querySelector('.menu-toggle');
        if (navEl && navEl.classList.contains('open')) {
          navEl.classList.remove('open');
          if (toggleEl) toggleEl.setAttribute('aria-expanded', 'false');
        }
      }
      panel.hidden = !willOpen;
      btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      btn.classList.toggle('is-open', willOpen);
    });

    if (openDisplayBtn && mainView && displayView) {
      openDisplayBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        mainView.hidden = true;
        displayView.hidden = false;
        if (backDisplayBtn) backDisplayBtn.focus();
      });
    }

    if (backDisplayBtn && mainView && displayView) {
      backDisplayBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        displayView.hidden = true;
        mainView.hidden = false;
        if (openDisplayBtn) openDisplayBtn.focus();
      });
    }
  }

  document.addEventListener('click', (e) => {
    if (e.target.closest('#user-open-report-problem') || e.target.closest('[data-open-problem-modal="1"]')) {
      openProblemModal();
      return;
    }
    if (e.target.closest('#problem-report-close') || e.target.closest('#problem-report-cancel') || e.target === problemModal) {
      closeProblemModal();
    }
    if (panel && !panel.hidden && wrap && !wrap.contains(e.target)) {
      closeUserMenu();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (problemModal && !problemModal.hidden) {
        closeProblemModal();
      }
      if (panel && !panel.hidden) {
        closeUserMenu();
        if (btn) btn.focus();
      }
    }
  });
})();

// ---------------------------------------------------------------------------
// Mobile Search Overlay Bar (#mobile-search-btn -> #mobile-search-bar)
// ---------------------------------------------------------------------------
(() => {
  const sBtn = document.getElementById('mobile-search-btn');
  const sBar = document.getElementById('mobile-search-bar');
  const sInput = document.getElementById('mobile-search-input');
  const sClose = document.getElementById('mobile-search-close');
  if (!sBtn || !sBar) return;

  const setOpen = (open) => {
    sBar.hidden = !open;
    sBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    sBtn.classList.toggle('is-open', open);
    if (open) {
      const np = document.getElementById('notif-panel');
      const nb = document.getElementById('notif-bell-btn');
      if (np && !np.hidden) { np.hidden = true; if (nb) nb.setAttribute('aria-expanded', 'false'); }
      const up = document.getElementById('user-menu-panel');
      const ub = document.getElementById('user-menu-btn');
      if (up && !up.hidden) { up.hidden = true; if (ub) ub.setAttribute('aria-expanded', 'false'); }
      if (sInput) sInput.focus();
    }
  };

  sBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    setOpen(sBar.hidden);
  });
  if (sClose) sClose.addEventListener('click', () => setOpen(false));
  document.addEventListener('click', (e) => {
    if (!sBar.hidden && !sBar.contains(e.target) && e.target !== sBtn && !sBtn.contains(e.target)) {
      setOpen(false);
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !sBar.hidden) {
      setOpen(false);
      sBtn.focus();
    }
  });
})();

const toggle = document.querySelector('.menu-toggle');
const nav = document.querySelector('.topbar nav');
if (toggle && nav) {
  const closeNav = () => {
    nav.classList.remove('open');
    toggle.setAttribute('aria-expanded', 'false');
  };
  toggle.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = nav.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(open));
    if (open) {
      const np = document.getElementById('notif-panel');
      const nb = document.getElementById('notif-bell-btn');
      if (np && !np.hidden) {
        np.hidden = true;
        if (nb) { nb.setAttribute('aria-expanded', 'false'); nb.classList.remove('is-open'); }
      }
      const up = document.getElementById('user-menu-panel');
      const ub = document.getElementById('user-menu-btn');
      if (up && !up.hidden) {
        up.hidden = true;
        if (ub) { ub.setAttribute('aria-expanded', 'false'); ub.classList.remove('is-open'); }
      }
    }
  });
  document.addEventListener('click', (e) => {
    if (nav.classList.contains('open') && !nav.contains(e.target) && e.target !== toggle) {
      closeNav();
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && nav.classList.contains('open')) {
      closeNav();
    }
  });
}

document.querySelectorAll('form').forEach((f) => {
  f.addEventListener('submit', () => {
    const b = f.querySelector('button:not([type]),button[type="submit"]');
    if (b) {
      b.disabled = true;
      setTimeout(() => { b.disabled = false; }, 2500);
    }
  });
});

// Two-column Portfolio Profile tabs & Projects/Research filter
const upTabs = document.querySelectorAll('.up-tab');
const upPanels = document.querySelectorAll('.up-panel');
if (upTabs.length && upPanels.length) {
  const activateTab = (tabName) => {
    upTabs.forEach((t) => {
      const isActive = t.dataset.tab === tabName;
      t.setAttribute('aria-selected', isActive ? 'true' : 'false');
      t.classList.toggle('is-active', isActive);
    });
    upPanels.forEach((panel) => {
      panel.hidden = panel.id !== `panel-${tabName}`;
    });
    if (tabName === 'about') {
      document.querySelectorAll('#panel-about .up-timeline-line').forEach((line) => {
        line.style.animation = 'none';
        void line.offsetHeight;
        line.style.animation = '';
      });
    }
  };
  upTabs.forEach((t) => t.addEventListener('click', () => activateTab(t.dataset.tab)));
  document.querySelectorAll('[data-tab-jump]').forEach((btn) => {
    btn.addEventListener('click', () => activateTab(btn.dataset.tabJump));
  });
}

const workFilterBtns = document.querySelectorAll('.up-filter-btn');
const workCards = document.querySelectorAll('.up-work-card');
if (workFilterBtns.length && workCards.length) {
  workFilterBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const filter = btn.dataset.workFilter;
      workFilterBtns.forEach((b) => {
        const active = b === btn;
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
        b.classList.toggle('is-active', active);
      });
      workCards.forEach((card) => {
        card.hidden = filter !== 'default' && card.dataset.workType !== filter;
      });
    });
  });
}

const cvPermSelect = document.getElementById('cv-permission-select');
const leftCvAccess = document.getElementById('left-cv-access');
if (cvPermSelect && leftCvAccess) {
  cvPermSelect.addEventListener('change', () => {
    const opt = cvPermSelect.options[cvPermSelect.selectedIndex];
    leftCvAccess.textContent = (opt && opt.dataset.label) ? opt.dataset.label : cvPermSelect.value;
  });
}

// Inline Editable Bio in About Tab
const editBioBtn = document.getElementById('edit-bio-btn');
const bioDisplay = document.getElementById('bio-display');
const bioEditor = document.getElementById('bio-editor');
const bioTextarea = document.getElementById('bio-textarea');
const cancelBioBtn = document.getElementById('cancel-bio-btn');
if (editBioBtn && bioDisplay && bioEditor && bioTextarea && cancelBioBtn) {
  editBioBtn.addEventListener('click', () => {
    if (editBioBtn.dataset.emptyRewrite === '1') {
      bioTextarea.value = '';
    }
    bioDisplay.hidden = true;
    bioEditor.hidden = false;
    editBioBtn.hidden = true;
    bioTextarea.focus();
  });
  cancelBioBtn.addEventListener('click', () => {
    bioEditor.hidden = true;
    bioDisplay.hidden = false;
    editBioBtn.hidden = false;
  });
}

// WhatsApp-style Real-Time Messaging System
const waShell = document.getElementById('wa-shell');
const waFeed = document.getElementById('message-feed');
const waSendForm = document.getElementById('wa-send-form');
const waMsgInput = document.getElementById('wa-msg-input');
const waSendBtn = document.getElementById('wa-send-btn');

if (waShell) {
  const myUid = Number(waShell.dataset.uid) || 0;
  const waCsrf = waShell.dataset.csrf || '';

  // Sidebar search + filter pills (All | Unread | Clubs)
  const chatSearchInput = document.getElementById('wa-chat-search');
  const chatItems = () => [...waShell.querySelectorAll('.wa-chat-item')];
  const filterPills = waShell.querySelectorAll('[data-wa-filter]');
  let activeChatFilter = 'all';

  const applyChatFilters = () => {
    const q = (chatSearchInput ? chatSearchInput.value : '').trim().toLowerCase();
    let reqShown = 0;
    chatItems().forEach((el) => {
      const text = el.dataset.search || '';
      const isUnread = el.dataset.unread === '1';
      const isGroup = el.dataset.group === '1';
      const isClub = el.dataset.club === '1';
      const isReq = el.dataset.request === '1';
      let visible = !q || text.includes(q);
      if (activeChatFilter === 'requests') {
        visible = visible && isReq;
        if (visible) reqShown++;
      } else {
        if (isReq) visible = false;
        if (visible && activeChatFilter === 'unread') visible = isUnread;
        if (visible && activeChatFilter === 'groups') visible = isGroup;
        if (visible && activeChatFilter === 'clubs') visible = isClub;
      }
      el.hidden = !visible;
    });
    const reqBanner = document.getElementById('wa-open-requests-banner');
    if (reqBanner) reqBanner.hidden = activeChatFilter === 'requests';
    const emptyReq = document.getElementById('wa-empty-requests');
    if (emptyReq) emptyReq.hidden = !(activeChatFilter === 'requests' && reqShown === 0);
    const connSub = document.getElementById('wa-connected-subhead');
    if (connSub) {
      const anyConnVisible = [...waShell.querySelectorAll('.wa-connected-item')].some((el) => !el.hidden);
      connSub.hidden = !anyConnVisible;
    }
  };

  const openRequestsBanner = document.getElementById('wa-open-requests-banner');
  if (openRequestsBanner) {
    openRequestsBanner.addEventListener('click', () => {
      activeChatFilter = 'requests';
      filterPills.forEach((p) => {
        const on = p.dataset.waFilter === 'requests';
        p.classList.toggle('is-active', on);
        p.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      applyChatFilters();
    });
  }

  if (chatSearchInput) {
    chatSearchInput.addEventListener('input', applyChatFilters);
  }
  filterPills.forEach((pill) => {
    pill.addEventListener('click', () => {
      activeChatFilter = pill.dataset.waFilter || 'all';
      filterPills.forEach((p) => {
        const on = p === pill;
        p.classList.toggle('is-active', on);
        p.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      applyChatFilters();
    });
  });

  // New Chat contact picker drawer
  const newChatBtn = document.getElementById('wa-new-chat-btn');
  const newChatDrawer = document.getElementById('wa-new-chat-drawer');
  const closeDrawerBtn = document.getElementById('wa-close-drawer-btn');
  const contactSearchInput = document.getElementById('wa-contact-search');
  const contactForms = waShell.querySelectorAll('.wa-contact-form');

  if (newChatBtn && newChatDrawer) {
    newChatBtn.addEventListener('click', () => {
      newChatDrawer.hidden = false;
      newChatBtn.setAttribute('aria-expanded', 'true');
      if (contactSearchInput) {
        contactSearchInput.value = '';
        contactForms.forEach((f) => { f.hidden = false; });
        contactSearchInput.focus();
      }
    });
  }
  if (closeDrawerBtn && newChatDrawer) {
    closeDrawerBtn.addEventListener('click', () => {
      newChatDrawer.hidden = true;
      if (newChatBtn) newChatBtn.setAttribute('aria-expanded', 'false');
    });
  }
  if (contactSearchInput) {
    contactSearchInput.addEventListener('input', () => {
      const q = contactSearchInput.value.trim().toLowerCase();
      contactForms.forEach((f) => {
        const name = f.dataset.contactName || '';
        f.hidden = Boolean(q && !name.includes(q));
      });
    });
  }

  // New Group Chat drawer (connected members + group name + group picture)
  const newGroupBtn = document.getElementById('wa-new-group-btn');
  const newGroupDrawer = document.getElementById('wa-new-group-drawer');
  const closeGroupDrawerBtn = document.getElementById('wa-close-group-drawer-btn');
  const openGroupFromChatBtn = document.getElementById('wa-drawer-open-group');
  const groupPhotoInput = document.getElementById('wa-group-photo-input');
  const groupPhotoPreview = document.getElementById('wa-group-photo-preview');
  const groupPhotoPlaceholder = document.getElementById('wa-group-photo-placeholder');
  const groupMemberSearch = document.getElementById('wa-group-member-search');
  const groupSelectedCountEl = document.getElementById('wa-group-selected-count');
  const groupCreateForm = document.getElementById('wa-create-group-form');

  const openGroupDrawer = () => {
    if (!newGroupDrawer) return;
    if (newChatDrawer) {
      newChatDrawer.hidden = true;
      if (newChatBtn) newChatBtn.setAttribute('aria-expanded', 'false');
    }
    newGroupDrawer.hidden = false;
    if (newGroupBtn) newGroupBtn.setAttribute('aria-expanded', 'true');
    const titleInp = document.getElementById('wa-group-title-input');
    if (titleInp) titleInp.focus();
  };

  if (newGroupBtn && newGroupDrawer) {
    newGroupBtn.addEventListener('click', openGroupDrawer);
  }
  if (openGroupFromChatBtn) {
    openGroupFromChatBtn.addEventListener('click', openGroupDrawer);
  }
  if (closeGroupDrawerBtn && newGroupDrawer) {
    closeGroupDrawerBtn.addEventListener('click', () => {
      newGroupDrawer.hidden = true;
      if (newGroupBtn) newGroupBtn.setAttribute('aria-expanded', 'false');
    });
  }
  if (groupPhotoInput && groupPhotoPreview && groupPhotoPlaceholder) {
    groupPhotoInput.addEventListener('change', () => {
      const f = groupPhotoInput.files && groupPhotoInput.files[0];
      if (!f) {
        groupPhotoPreview.hidden = true;
        groupPhotoPreview.src = '';
        groupPhotoPlaceholder.hidden = false;
        return;
      }
      const reader = new FileReader();
      reader.onload = () => {
        if (typeof reader.result === 'string') {
          groupPhotoPreview.src = reader.result;
          groupPhotoPreview.hidden = false;
          groupPhotoPlaceholder.hidden = true;
        }
      };
      reader.readAsDataURL(f);
    });
  }
  if (groupMemberSearch) {
    groupMemberSearch.addEventListener('input', () => {
      const q = groupMemberSearch.value.trim().toLowerCase();
      waShell.querySelectorAll('.wa-group-member-row').forEach((row) => {
        const name = row.dataset.memberName || '';
        row.hidden = Boolean(q && !name.includes(q));
      });
    });
  }
  const updateGroupSelectedCount = () => {
    if (!groupSelectedCountEl) return;
    const checked = waShell.querySelectorAll('.wa-group-member-cb:checked').length;
    groupSelectedCountEl.textContent = `Select connected people below (${checked} selected)`;
  };
  waShell.querySelectorAll('.wa-group-member-cb').forEach((cb) => {
    cb.addEventListener('change', updateGroupSelectedCount);
  });
  if (groupCreateForm) {
    groupCreateForm.addEventListener('submit', (e) => {
      const checked = waShell.querySelectorAll('.wa-group-member-cb:checked').length;
      if (checked < 1) {
        e.preventDefault();
        window.alert('Please select at least one connected person for the group chat.');
      }
    });
  }

  // Group Info Modal & Add-member filter
  const groupInfoBtn = document.getElementById('wa-group-info-btn');
  const groupInfoModal = document.getElementById('wa-group-info-modal');
  const groupInfoClose = document.getElementById('wa-group-info-close');
  const addMemberSearch = document.getElementById('wa-add-member-search');
  if (addMemberSearch) {
    addMemberSearch.addEventListener('input', () => {
      const q = addMemberSearch.value.trim().toLowerCase();
      document.querySelectorAll('.wa-add-member-row').forEach((row) => {
        const name = row.dataset.memberName || '';
        row.hidden = Boolean(q && !name.includes(q));
      });
    });
  }
  if (groupInfoBtn && groupInfoModal) {
    groupInfoBtn.addEventListener('click', () => { groupInfoModal.hidden = false; });
    if (groupInfoClose) groupInfoClose.addEventListener('click', () => { groupInfoModal.hidden = true; });
    groupInfoModal.addEventListener('click', (e) => {
      if (e.target === groupInfoModal) groupInfoModal.hidden = true;
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !groupInfoModal.hidden) groupInfoModal.hidden = true;
    });
  }

  // Sync full-screen active chat state & ensure message feed fits cleanly
  if (waShell) {
    document.body.classList.toggle('has-active-chat', waShell.classList.contains('has-active-chat'));
  }

  // Real-time sidebar presence & preview polling (online vs offline status)
  const pollConversations = async () => {
    try {
      const r = await fetch('api/messages.php?action=conversations', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const j = await r.json();
      if (!j || !j.success || !j.data || !Array.isArray(j.data.conversations)) return;
      j.data.conversations.forEach((c) => {
        const row = waShell.querySelector(`.wa-chat-item[data-conv-id="${c.id}"]`);
        if (!row) return;
        const dot = row.querySelector('.wa-presence-dot');
        if (dot && c.type === 'direct') {
          dot.classList.toggle('is-online', Boolean(c.peer_is_online));
          dot.classList.toggle('is-offline', !c.peer_is_online);
          dot.title = c.peer_is_online ? 'Online' : 'Offline';
        }
        const prev = row.querySelector('.wa-chat-preview');
        if (prev) {
          const mine = Number(c.last_sender_id) === myUid;
          let txt = c.last_body || '';
          if (c.last_has_image && c.last_att_is_image && txt) txt = `📷 ${txt}`;
          else if (c.last_has_image && c.last_att_is_image) txt = '📷 Photo';
          else if (c.last_has_image && txt) txt = `📎 ${txt}`;
          else if (c.last_has_image) txt = `📎 ${c.last_att_name || 'File'}`;
          else if (!txt) txt = 'Tap to start chatting';
          prev.innerHTML = (mine ? '<span class="wa-preview-ticks" aria-hidden="true">✓✓</span> ' : '') + txt.replace(/</g, '&lt;');
        }
        const tm = row.querySelector('.wa-chat-time');
        if (tm && c.time_short) tm.textContent = c.time_short;
      });
      if (typeof window.syncUnreadMessagesUI === 'function' && typeof j.data.unread_total === 'number') {
        window.syncUnreadMessagesUI(j.data.unread_total);
      }
    } catch (_) {}
  };
  setInterval(pollConversations, 6000);

  // Active Chat features (AJAX send with text/photo, 3.5s polling, real online/offline status)
  if (waFeed) {
    waFeed.scrollTop = waFeed.scrollHeight;
    const convId = Number(waFeed.dataset.conversation) || 0;
    const peerStatusEl = document.getElementById('wa-peer-status');
    const headDotEl = document.getElementById('wa-head-presence-dot');
    const activeConvType = peerStatusEl ? (peerStatusEl.dataset.convType || 'direct') : 'direct';
    const msgFileInput = document.getElementById('wa-msg-image');
    const attachBtn = document.getElementById('wa-attach-btn');
    const imgPreviewBar = document.getElementById('wa-img-preview');
    const imgPreviewThumb = document.getElementById('wa-img-preview-thumb');
    const filePreviewBadge = document.getElementById('wa-file-preview-badge');
    const imgPreviewName = document.getElementById('wa-img-preview-name');
    const imgPreviewSub = document.getElementById('wa-img-preview-sub');
    const imgPreviewRemove = document.getElementById('wa-img-preview-remove');
    let lastMsgId = Math.max(0, ...[...waFeed.querySelectorAll('[data-message-id]')].map((n) => Number(n.dataset.messageId) || 0));

    const fmtBytes = (b) => {
      if (!b || b < 1024) return `${Math.max(1, b || 0)} B`;
      if (b < 1048576) return `${Math.round(b / 1024)} KB`;
      return `${(b / 1048576).toFixed(1)} MB`;
    };

    const compressChatImage = (file) => new Promise((resolve) => {
      if (!file || file.size <= 900000 || !file.type.startsWith('image/')) {
        resolve(file);
        return;
      }
      const img = new Image();
      const url = URL.createObjectURL(file);
      img.onload = () => {
        URL.revokeObjectURL(url);
        const maxDim = 1400;
        let { width, height } = img;
        if (width > maxDim || height > maxDim) {
          if (width >= height) {
            height = Math.max(1, Math.round(height * (maxDim / width)));
            width = maxDim;
          } else {
            width = Math.max(1, Math.round(width * (maxDim / height)));
            height = maxDim;
          }
        }
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) { resolve(file); return; }
        ctx.drawImage(img, 0, 0, width, height);
        canvas.toBlob((blob) => {
          if (blob && blob.size < file.size) {
            resolve(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
          } else {
            resolve(file);
          }
        }, 'image/jpeg', 0.82);
      };
      img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
      img.src = url;
    });

    const clearAttachedImage = () => {
      if (msgFileInput) msgFileInput.value = '';
      if (imgPreviewThumb) { imgPreviewThumb.src = ''; imgPreviewThumb.hidden = true; }
      if (filePreviewBadge) filePreviewBadge.hidden = true;
      if (imgPreviewBar) imgPreviewBar.hidden = true;
    };

    const previewAttachedFile = (file) => {
      if (!file || !imgPreviewBar) return;
      if (imgPreviewName) imgPreviewName.textContent = file.name || 'Selected file';
      if (imgPreviewSub) imgPreviewSub.textContent = `${fmtBytes(file.size)} · Ready to send`;
      const isImg = /^image\/(jpeg|png|webp)$/i.test(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
      if (isImg && imgPreviewThumb) {
        if (filePreviewBadge) filePreviewBadge.hidden = true;
        const reader = new FileReader();
        reader.onload = () => {
          if (typeof reader.result === 'string') {
            imgPreviewThumb.src = reader.result;
            imgPreviewThumb.hidden = false;
            imgPreviewBar.hidden = false;
          }
        };
        reader.readAsDataURL(file);
      } else {
        if (imgPreviewThumb) { imgPreviewThumb.src = ''; imgPreviewThumb.hidden = true; }
        if (filePreviewBadge) {
          const ext = (file.name.split('.').pop() || 'FILE').toUpperCase().slice(0, 6);
          filePreviewBadge.textContent = ext;
          filePreviewBadge.hidden = false;
        }
        imgPreviewBar.hidden = false;
      }
    };

    if (attachBtn && msgFileInput) {
      attachBtn.addEventListener('click', () => msgFileInput.click());
      msgFileInput.addEventListener('change', () => {
        const f = msgFileInput.files && msgFileInput.files[0];
        if (f) previewAttachedFile(f);
        else clearAttachedImage();
      });
    }
    if (imgPreviewRemove) {
      imgPreviewRemove.addEventListener('click', clearAttachedImage);
    }

    const appendBubble = (m) => {
      if (waFeed.querySelector(`[data-message-id="${m.id}"]`)) return;
      const dateLbl = m.date_label || 'Today';
      const existingDates = [...waFeed.querySelectorAll('.wa-date-pill')];
      const lastDateEl = existingDates[existingDates.length - 1];
      if (!lastDateEl || lastDateEl.dataset.dateLabel !== dateLbl) {
        const dp = document.createElement('div');
        dp.className = 'wa-date-pill';
        dp.dataset.dateLabel = dateLbl;
        const sp = document.createElement('span');
        sp.textContent = dateLbl;
        dp.appendChild(sp);
        waFeed.appendChild(dp);
      }

      const sysNotice = waFeed.querySelector('.wa-sys-notice');
      if (sysNotice) sysNotice.remove();

      const mine = Number(m.sender_user_id) === myUid;
      const prevEl = waFeed.lastElementChild;
      const sameSenderPrev = prevEl && prevEl.classList.contains('wa-msg-row') && prevEl.classList.contains(mine ? 'mine' : 'theirs');
      const isImgAtt = Boolean(m.attachment_url && m.is_image !== false);

      const row = document.createElement('div');
      row.className = `wa-msg-row ${mine ? 'mine' : 'theirs'} ${sameSenderPrev ? 'is-grouped' : 'is-first'}`;

      const bubble = document.createElement('div');
      bubble.className = `wa-msg ${mine ? 'mine' : 'theirs'} ${sameSenderPrev ? 'is-grouped' : 'is-first'}${isImgAtt ? ' has-photo' : ''}`;
      bubble.dataset.messageId = String(m.id);
      bubble.dataset.createdTs = String(Math.floor(Date.now() / 1000));
      bubble.dataset.senderName = mine ? 'You' : (m.name || 'Member');
      bubble.dataset.isMine = mine ? '1' : '0';
      bubble.dataset.msgRaw = String(m.body || '');
      bubble.dataset.attUrl = String(m.attachment_url || '');
      bubble.dataset.isImage = isImgAtt ? '1' : '0';
      bubble.dataset.attName = String(m.attachment_name || '');
      bubble.dataset.msgText = String((m.body || '') + ' ' + (m.attachment_name || '')).toLowerCase();

      const moreBtn = document.createElement('button');
      moreBtn.type = 'button';
      moreBtn.className = 'wa-msg-more-btn';
      moreBtn.setAttribute('aria-label', 'Message options');
      moreBtn.title = 'More options';
      moreBtn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>';
      row.appendChild(moreBtn);
      row.appendChild(bubble);

      if (m.is_forwarded) {
        const fwdTag = document.createElement('span');
        fwdTag.className = 'wa-forwarded-tag';
        fwdTag.textContent = '↪ Forwarded';
        bubble.appendChild(fwdTag);
      }

      if (!mine && !sameSenderPrev && (activeConvType === 'group' || activeConvType === 'club_inquiry') && m.name) {
        const tag = document.createElement('b');
        tag.className = 'wa-sender-tag';
        tag.textContent = m.name;
        bubble.appendChild(tag);
      }

      if (m.reply_to && m.reply_to.id) {
        const rq = document.createElement('button');
        rq.type = 'button';
        rq.className = `wa-reply-quote${m.reply_to.is_deleted ? ' is-deleted' : ''}`;
        rq.dataset.jumpMsgId = String(m.reply_to.id);
        const qb = document.createElement('b');
        qb.textContent = m.reply_to.sender_name || 'Member';
        const qs = document.createElement('span');
        qs.textContent = m.reply_to.snippet || 'Message';
        rq.append(qb, qs);
        bubble.appendChild(rq);
      }

      if (m.attachment_url && isImgAtt) {
        const link = document.createElement('a');
        link.href = m.attachment_url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.className = 'wa-msg-photo-link';
        const img = document.createElement('img');
        img.src = m.attachment_url;
        img.alt = 'Shared picture in chat';
        img.className = 'wa-msg-img';
        img.loading = 'lazy';
        link.appendChild(img);
        bubble.appendChild(link);
      } else if (m.attachment_url) {
        const card = document.createElement('a');
        card.href = m.attachment_url;
        card.className = 'wa-file-card';
        card.setAttribute('download', '');
        const badge = document.createElement('span');
        badge.className = 'wa-file-badge';
        const ext = ((m.attachment_name || 'FILE').split('.').pop() || 'FILE').toUpperCase().slice(0, 6);
        badge.textContent = ext;
        const metaBox = document.createElement('span');
        metaBox.className = 'wa-file-meta';
        const bEl = document.createElement('b');
        bEl.textContent = m.attachment_name || 'Shared file';
        const sEl = document.createElement('small');
        sEl.textContent = m.attachment_size_label ? `${m.attachment_size_label} · Click to download` : 'Click to download';
        metaBox.append(bEl, sEl);
        const dl = document.createElement('span');
        dl.className = 'wa-file-dl';
        dl.setAttribute('aria-hidden', 'true');
        dl.textContent = '⬇';
        card.append(badge, metaBox, dl);
        bubble.appendChild(card);
      }

      const content = document.createElement('div');
      content.className = 'wa-msg-content';

      if (m.body && m.body.trim() !== '') {
        const textSpan = document.createElement('span');
        textSpan.className = 'wa-msg-text';
        textSpan.textContent = m.body;
        content.appendChild(textSpan);
      }

      const meta = document.createElement('span');
      meta.className = 'wa-msg-meta';
      const sm = document.createElement('small');
      sm.textContent = m.time_short || '';
      meta.appendChild(sm);

      if (mine) {
        const ticks = document.createElement('span');
        ticks.className = `wa-ticks${m.is_read ? ' is-read' : ''}`;
        ticks.title = m.is_read ? 'Read' : 'Delivered';
        ticks.innerHTML = '<svg viewBox="0 0 18 11" width="16" height="10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 5.5 4.5 9 11 1.5"/><polyline points="6.5 5.5 10 9 16.5 1.5"/></svg>';
        meta.appendChild(ticks);
      }

      content.appendChild(meta);
      bubble.appendChild(content);
      waFeed.appendChild(row);
      waFeed.scrollTop = waFeed.scrollHeight;
      lastMsgId = Math.max(lastMsgId, Number(m.id) || 0);

      // Update left sidebar chat preview immediately
      const sideRow = waShell.querySelector(`.wa-chat-item[data-conv-id="${convId}"]`);
      if (sideRow) {
        const prev = sideRow.querySelector('.wa-chat-preview');
        const tm = sideRow.querySelector('.wa-chat-time');
        let previewBody = m.body || '';
        if (m.attachment_url && isImgAtt && previewBody) previewBody = `📷 ${previewBody}`;
        else if (m.attachment_url && isImgAtt) previewBody = '📷 Photo';
        else if (m.attachment_url && previewBody) previewBody = `📎 ${previewBody}`;
        else if (m.attachment_url) previewBody = `📎 ${m.attachment_name || 'File'}`;
        if (prev) prev.innerHTML = (mine ? '<span class="wa-preview-ticks" aria-hidden="true">✓✓</span> ' : '') + previewBody.replace(/</g, '&lt;');
        if (tm && m.time_short) tm.textContent = m.time_short;
      }
    };

    // Toast notification helper
    const toastEl = document.getElementById('wa-toast');
    let toastTimer = null;
    const showWaToast = (msg) => {
      if (!toastEl) return;
      toastEl.textContent = msg;
      toastEl.hidden = false;
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => { toastEl.hidden = true; }, 2200);
    };

    // Reply quote bar
    const replyPreview = document.getElementById('wa-reply-preview');
    const replyPreviewName = document.getElementById('wa-reply-preview-name');
    const replyPreviewText = document.getElementById('wa-reply-preview-text');
    const replyPreviewClose = document.getElementById('wa-reply-preview-close');
    const replyToInput = document.getElementById('wa-reply-to-input');

    const clearReplyTarget = () => {
      if (replyToInput) replyToInput.value = '0';
      if (replyPreview) replyPreview.hidden = true;
    };
    const setReplyTarget = (bubbleEl) => {
      if (!bubbleEl || !replyToInput || !replyPreview) return;
      const mid = Number(bubbleEl.dataset.messageId) || 0;
      const sName = bubbleEl.dataset.senderName || 'Member';
      const raw = (bubbleEl.dataset.msgRaw || '').trim();
      const attUrl = bubbleEl.dataset.attUrl || '';
      const isImg = bubbleEl.dataset.isImage === '1';
      const attName = bubbleEl.dataset.attName || '';
      const snip = raw || (attUrl ? (isImg ? '📷 Photo' : `📎 ${attName || 'File'}`) : 'Message');
      replyToInput.value = String(mid);
      if (replyPreviewName) replyPreviewName.textContent = sName;
      if (replyPreviewText) replyPreviewText.textContent = snip.length > 90 ? `${snip.slice(0, 87)}...` : snip;
      replyPreview.hidden = false;
      if (waMsgInput) waMsgInput.focus();
    };
    if (replyPreviewClose) replyPreviewClose.addEventListener('click', clearReplyTarget);

    // Click reply quote to jump & highlight original message
    waFeed.addEventListener('click', (e) => {
      const qBtn = e.target.closest('.wa-reply-quote[data-jump-msg-id]');
      if (!qBtn) return;
      const targetId = qBtn.dataset.jumpMsgId || '';
      const targetEl = waFeed.querySelector(`[data-message-id="${targetId}"]`);
      if (!targetEl) {
        showWaToast('Original message is older or unavailable');
        return;
      }
      targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
      targetEl.classList.add('is-match');
      setTimeout(() => targetEl.classList.remove('is-match'), 1400);
    });

    // Forward Modal
    const fwdModal = document.getElementById('wa-forward-modal');
    const fwdClose = document.getElementById('wa-forward-close');
    const fwdCancel = document.getElementById('wa-forward-cancel');
    const fwdForm = document.getElementById('wa-forward-form');
    const fwdMsgIdEl = document.getElementById('wa-forward-msg-id');
    const fwdPreviewEl = document.getElementById('wa-forward-preview');
    const fwdSearchEl = document.getElementById('wa-forward-search');

    const closeForwardModal = () => {
      if (fwdModal) fwdModal.hidden = true;
    };
    const openForwardModal = (bubbleEl) => {
      if (!fwdModal || !bubbleEl) return;
      const mid = Number(bubbleEl.dataset.messageId) || 0;
      const raw = (bubbleEl.dataset.msgRaw || '').trim();
      const attUrl = bubbleEl.dataset.attUrl || '';
      const isImg = bubbleEl.dataset.isImage === '1';
      const attName = bubbleEl.dataset.attName || '';
      if (fwdMsgIdEl) fwdMsgIdEl.value = String(mid);
      if (fwdPreviewEl) {
        const desc = raw || (attUrl ? (isImg ? '📷 Photo' : `📎 ${attName || 'File'}`) : 'Message');
        fwdPreviewEl.textContent = desc.length > 100 ? `${desc.slice(0, 97)}...` : desc;
      }
      if (fwdSearchEl) fwdSearchEl.value = '';
      fwdModal.querySelectorAll('.wa-fwd-row').forEach((r) => { r.hidden = false; });
      fwdModal.querySelectorAll('.wa-fwd-cb').forEach((cb) => { cb.checked = false; });
      fwdModal.hidden = false;
      if (fwdSearchEl) fwdSearchEl.focus();
    };
    if (fwdClose) fwdClose.addEventListener('click', closeForwardModal);
    if (fwdCancel) fwdCancel.addEventListener('click', closeForwardModal);
    if (fwdModal) fwdModal.addEventListener('click', (e) => { if (e.target === fwdModal) closeForwardModal(); });
    if (fwdSearchEl) {
      fwdSearchEl.addEventListener('input', () => {
        const q = fwdSearchEl.value.trim().toLowerCase();
        fwdModal.querySelectorAll('.wa-fwd-row').forEach((r) => {
          r.hidden = Boolean(q && !(r.dataset.fwdName || '').includes(q));
        });
      });
    }
    if (fwdForm) {
      fwdForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const convIds = [...fwdForm.querySelectorAll('input[name="conversation_ids[]"]:checked')].map((c) => Number(c.value));
        const userIds = [...fwdForm.querySelectorAll('input[name="user_ids[]"]:checked')].map((c) => Number(c.value));
        if (!convIds.length && !userIds.length) {
          showWaToast('Select at least one chat or member');
          return;
        }
        const subBtn = document.getElementById('wa-forward-submit');
        if (subBtn) subBtn.disabled = true;
        try {
          const r = await fetch('api/messages.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': waCsrf },
            body: JSON.stringify({
              op: 'forward_message',
              message_id: Number(fwdMsgIdEl ? fwdMsgIdEl.value : 0),
              conversation_ids: convIds,
              user_ids: userIds,
              csrf: waCsrf,
            }),
          });
          const j = await r.json();
          if (j && j.success) {
            closeForwardModal();
            showWaToast(j.message || 'Message forwarded');
            pollConversations();
            if (convIds.includes(convId)) pollMessages();
          } else {
            window.alert((j && j.message) || 'Could not forward message.');
          }
        } catch (_) {
          window.alert('Could not forward message right now.');
        } finally {
          if (subBtn) subBtn.disabled = false;
        }
      });
    }

    // Message Context Menu (Desktop 3-dot + Right-click, Mobile Long-hold)
    const ctxMenu = document.getElementById('wa-msg-ctx-menu');
    const ctxBackdrop = document.getElementById('wa-msg-ctx-backdrop');
    const ctxCopy = document.getElementById('wa-ctx-copy');
    const ctxSave = document.getElementById('wa-ctx-save');
    const ctxSaveLbl = document.getElementById('wa-ctx-save-label');
    const ctxDel = document.getElementById('wa-ctx-delete');
    let ctxBubble = null;

    const closeCtxMenu = () => {
      if (ctxMenu) ctxMenu.hidden = true;
      if (ctxBackdrop) ctxBackdrop.hidden = true;
      if (ctxBubble) {
        const activeRow = ctxBubble.closest('.wa-msg-row');
        if (activeRow) activeRow.classList.remove('is-ctx-active');
      }
      ctxBubble = null;
    };

    const openCtxMenu = (bubbleEl, clientX = null, clientY = null) => {
      if (!ctxMenu || !bubbleEl) return;
      if (ctxBubble && ctxBubble !== bubbleEl) {
        const prevRow = ctxBubble.closest('.wa-msg-row');
        if (prevRow) prevRow.classList.remove('is-ctx-active');
      }
      ctxBubble = bubbleEl;
      const curRow = bubbleEl.closest('.wa-msg-row');
      if (curRow) curRow.classList.add('is-ctx-active');
      const rawText = (bubbleEl.dataset.msgRaw || '').trim();
      const attUrl = bubbleEl.dataset.attUrl || '';
      const isImg = bubbleEl.dataset.isImage === '1';
      const isMine = bubbleEl.dataset.isMine === '1';

      if (ctxCopy) ctxCopy.hidden = (rawText === '');
      if (ctxSave) {
        if (attUrl !== '') {
          ctxSave.href = `${attUrl}${attUrl.includes('?') ? '&' : '?'}dl=1`;
          if (ctxSaveLbl) ctxSaveLbl.textContent = isImg ? 'Save picture' : 'Save file';
          ctxSave.hidden = false;
        } else {
          ctxSave.hidden = true;
        }
      }
      if (ctxDel) ctxDel.hidden = !isMine;

      const isMobile = window.matchMedia('(max-width: 760px)').matches;
      ctxMenu.hidden = false;
      if (ctxBackdrop) ctxBackdrop.hidden = !isMobile;

      if (isMobile) {
        ctxMenu.classList.add('is-sheet');
        ctxMenu.style.left = '';
        ctxMenu.style.top = '';
      } else {
        ctxMenu.classList.remove('is-sheet');
        const mw = ctxMenu.offsetWidth || 195;
        const mh = ctxMenu.offsetHeight || 220;
        const pad = 10;
        let x = typeof clientX === 'number' ? clientX : 100;
        let y = typeof clientY === 'number' ? clientY : 100;
        if (x + mw > window.innerWidth - pad) x = Math.max(pad, window.innerWidth - mw - pad);
        if (y + mh > window.innerHeight - pad) y = Math.max(pad, window.innerHeight - mh - pad);
        ctxMenu.style.left = `${x}px`;
        ctxMenu.style.top = `${y}px`;
      }
    };

    if (ctxBackdrop) ctxBackdrop.addEventListener('click', closeCtxMenu);

    // Desktop 3-dot click
    waFeed.addEventListener('click', (e) => {
      const moreBtn = e.target.closest('.wa-msg-more-btn');
      if (!moreBtn) return;
      e.preventDefault();
      e.stopPropagation();
      const row = moreBtn.closest('.wa-msg-row');
      const bubbleEl = row ? row.querySelector('.wa-msg') : moreBtn.closest('.wa-msg');
      const rect = moreBtn.getBoundingClientRect();
      openCtxMenu(bubbleEl, rect.left, rect.bottom + 4);
    });

    // Desktop right-click
    waFeed.addEventListener('contextmenu', (e) => {
      const bubbleEl = e.target.closest('.wa-msg');
      if (!bubbleEl) return;
      e.preventDefault();
      openCtxMenu(bubbleEl, e.clientX, e.clientY);
    });

    // Mobile long-hold (420ms, cancels cleanly on scroll)
    let lpTimer = null;
    let lpStartX = 0;
    let lpStartY = 0;
    let lpTriggered = false;
    waFeed.addEventListener('touchstart', (e) => {
      if (e.touches.length !== 1) return;
      const bubbleEl = e.target.closest('.wa-msg');
      if (!bubbleEl) return;
      lpTriggered = false;
      lpStartX = e.touches[0].clientX;
      lpStartY = e.touches[0].clientY;
      clearTimeout(lpTimer);
      lpTimer = setTimeout(() => {
        lpTriggered = true;
        openCtxMenu(bubbleEl);
      }, 420);
    }, { passive: true });
    waFeed.addEventListener('touchmove', (e) => {
      if (!lpTimer || !e.touches[0]) return;
      if (Math.abs(e.touches[0].clientX - lpStartX) > 10 || Math.abs(e.touches[0].clientY - lpStartY) > 10) {
        clearTimeout(lpTimer);
        lpTimer = null;
      }
    }, { passive: true });
    waFeed.addEventListener('touchend', (e) => {
      clearTimeout(lpTimer);
      lpTimer = null;
      if (lpTriggered) {
        e.preventDefault();
        lpTriggered = false;
      }
    });
    waFeed.addEventListener('touchcancel', () => {
      clearTimeout(lpTimer);
      lpTimer = null;
    });

    if (ctxMenu) {
      ctxMenu.addEventListener('click', async (e) => {
        const item = e.target.closest('[data-ctx-action]');
        if (!item || !ctxBubble) return;
        const action = item.dataset.ctxAction;
        const targetBubble = ctxBubble;
        const msgId = Number(targetBubble.dataset.messageId) || 0;

        if (action === 'save') {
          setTimeout(closeCtxMenu, 80);
          return;
        }
        e.preventDefault();
        closeCtxMenu();

        if (action === 'reply') {
          setReplyTarget(targetBubble);
        } else if (action === 'copy') {
          const textToCopy = targetBubble.dataset.msgRaw || '';
          try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
              await navigator.clipboard.writeText(textToCopy);
            } else {
              const ta = document.createElement('textarea');
              ta.value = textToCopy;
              ta.style.position = 'fixed';
              ta.style.opacity = '0';
              document.body.appendChild(ta);
              ta.select();
              document.execCommand('copy');
              ta.remove();
            }
            showWaToast('Copied to clipboard');
          } catch (_) {
            showWaToast('Could not copy message');
          }
        } else if (action === 'forward') {
          openForwardModal(targetBubble);
        } else if (action === 'delete' && msgId > 0) {
          if (!window.confirm('Delete this sent message for everyone in the chat?')) return;
          try {
            const r = await fetch('api/messages.php', {
              method: 'POST',
              credentials: 'same-origin',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': waCsrf },
              body: JSON.stringify({ op: 'delete_message', message_id: msgId, conversation_id: convId, csrf: waCsrf }),
            });
            const j = await r.json();
            if (j && j.success) {
              const delRow = targetBubble.closest('.wa-msg-row') || targetBubble;
              delRow.remove();
              pollConversations();
              showWaToast('Message deleted');
            } else if (j && j.message) {
              window.alert(j.message);
            }
          } catch (_) {
            window.alert('Could not delete message right now.');
          }
        }
      });
    }

    document.addEventListener('click', (e) => {
      if (ctxMenu && !ctxMenu.hidden && !ctxMenu.contains(e.target) && !e.target.closest('.wa-msg-more-btn')) {
        closeCtxMenu();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeCtxMenu();
        closeForwardModal();
      }
    });

    const pollMessages = async () => {
      try {
        const r = await fetch(`api/messages.php?id=${encodeURIComponent(convId)}&after=${lastMsgId}`, {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
        });
        const j = await r.json();
        if (!j || !j.success || !j.data) return;

        // Live update active peer online/offline state or group active member count
        if (peerStatusEl) {
          if (j.data.conv_type === 'direct') {
            const on = Boolean(j.data.peer_is_online);
            const roleLbl = peerStatusEl.dataset.peerRole || (j.data.peer_role ? j.data.peer_role.charAt(0).toUpperCase() + j.data.peer_role.slice(1) : '');
            const prefix = roleLbl ? `${roleLbl} · ` : '';
            peerStatusEl.innerHTML = `<span class="wa-status-inline ${on ? 'is-online' : 'is-offline'}">${prefix}${on ? 'online' : 'offline'}</span>`;
            if (headDotEl) {
              headDotEl.classList.toggle('is-online', on);
              headDotEl.classList.toggle('is-offline', !on);
            }
          } else if (j.data.conv_type === 'group') {
            const tot = Number(j.data.group_member_count) || 0;
            const onCnt = Number(j.data.group_online_count) || 0;
            peerStatusEl.textContent = `${tot} members · ${onCnt} online`;
            if (Array.isArray(j.data.group_members)) {
              j.data.group_members.forEach((gm) => {
                const row = document.querySelector(`[data-gm-id="${gm.id}"]`);
                if (!row) return;
                const gOn = Boolean(gm.is_online);
                const gDot = row.querySelector('.wa-presence-dot');
                const gSub = row.querySelector('.gm-sub');
                const gPill = row.querySelector('.gm-pill');
                const roleTxt = row.dataset.gmRole || '';
                if (gDot) {
                  gDot.classList.toggle('is-online', gOn);
                  gDot.classList.toggle('is-offline', !gOn);
                }
                if (gSub) gSub.textContent = `${roleTxt} · ${gOn ? 'online' : 'offline'}`;
                if (gPill) {
                  gPill.textContent = gOn ? 'Online' : 'Offline';
                  gPill.classList.toggle('active', gOn);
                }
              });
            }
          }
        }

        // Upgrade grey double-ticks -> blue double-ticks when peer reads up to timestamp
        const peerReadTs = Number(j.data.peer_last_read_ts) || 0;
        if (peerReadTs > 0) {
          waFeed.querySelectorAll('.wa-msg.mine').forEach((msgEl) => {
            const cts = Number(msgEl.dataset.createdTs) || 0;
            const tk = msgEl.querySelector('.wa-ticks');
            if (tk && cts > 0 && cts <= peerReadTs) {
              tk.classList.add('is-read');
              tk.title = 'Read';
            }
          });
        }

        if (Array.isArray(j.data.deleted_ids)) {
          j.data.deleted_ids.forEach((delId) => {
            const delEl = waFeed.querySelector(`[data-message-id="${delId}"]`);
            if (delEl) (delEl.closest('.wa-msg-row') || delEl).remove();
          });
        }

        if (Array.isArray(j.data.messages)) {
          j.data.messages.forEach(appendBubble);
        }
        if (typeof window.syncUnreadMessagesUI === 'function' && typeof j.data.unread_total === 'number') {
          window.syncUnreadMessagesUI(j.data.unread_total);
        }
      } catch (_) {}
    };
    setInterval(pollMessages, 3500);

    // Auto-resize composer textarea & Enter-to-send (supports text, image, or text + image)
    const sendAjaxMessage = async () => {
      if (!convId) return;
      const text = waMsgInput ? waMsgInput.value.trim() : '';
      const hasFile = Boolean(msgFileInput && msgFileInput.files && msgFileInput.files.length > 0);
      const replyId = replyToInput ? (Number(replyToInput.value) || 0) : 0;
      if (!text && !hasFile) return;
      if (waSendBtn) waSendBtn.disabled = true;
      try {
        let r;
        if (hasFile) {
          const uploadFile = await compressChatImage(msgFileInput.files[0]);
          const fd = new FormData();
          fd.set('csrf', waCsrf);
          fd.set('conversation_id', String(convId));
          fd.set('body', text);
          if (replyId > 0) fd.set('reply_to_message_id', String(replyId));
          fd.set('attachment', uploadFile);
          r = await fetch('api/messages.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': waCsrf },
            body: fd,
          });
        } else {
          r = await fetch('api/messages.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': waCsrf,
            },
            body: JSON.stringify({ conversation_id: convId, body: text, reply_to_message_id: replyId, csrf: waCsrf }),
          });
        }
        if (r.status === 413) {
          window.alert('Picture is too large for upload. Please choose a smaller image.');
          return;
        }
        let j = null;
        try {
          j = await r.json();
        } catch (_) {
          window.alert('Could not send message right now. Please refresh and try again.');
          return;
        }
        if (j && j.success && j.data && j.data.message) {
          if (waMsgInput) {
            waMsgInput.value = '';
            waMsgInput.style.height = 'auto';
          }
          clearAttachedImage();
          clearReplyTarget();
          appendBubble(j.data.message);
        } else if (j && j.message) {
          window.alert(j.message);
        }
      } catch (_) {
      } finally {
        if (waSendBtn) waSendBtn.disabled = false;
        if (waMsgInput) waMsgInput.focus();
      }
    };

    if (waSendForm) {
      waSendForm.addEventListener('submit', (e) => {
        e.preventDefault();
        sendAjaxMessage();
      });
    }
    if (waMsgInput) {
      waMsgInput.addEventListener('input', () => {
        waMsgInput.style.height = 'auto';
        waMsgInput.style.height = Math.min(waMsgInput.scrollHeight, 110) + 'px';
      });
      waMsgInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
          e.preventDefault();
          sendAjaxMessage();
        }
      });
    }

    // Emoji picker
    const emojiBtn = document.getElementById('wa-emoji-btn');
    const emojiPop = document.getElementById('wa-emoji-pop');
    if (emojiBtn && emojiPop && waMsgInput) {
      emojiBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = emojiPop.hidden;
        emojiPop.hidden = !open;
        emojiBtn.setAttribute('aria-expanded', String(open));
      });
      emojiPop.querySelectorAll('.wa-emoji-choice').forEach((btn) => {
        btn.addEventListener('click', () => {
          const emo = btn.dataset.emoji || '';
          const s = waMsgInput.selectionStart || waMsgInput.value.length;
          const end = waMsgInput.selectionEnd || waMsgInput.value.length;
          waMsgInput.value = waMsgInput.value.slice(0, s) + emo + waMsgInput.value.slice(end);
          waMsgInput.focus();
          emojiPop.hidden = true;
          emojiBtn.setAttribute('aria-expanded', 'false');
        });
      });
      document.addEventListener('click', (e) => {
        if (!emojiPop.hidden && !emojiPop.contains(e.target) && e.target !== emojiBtn) {
          emojiPop.hidden = true;
          emojiBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }

    // In-chat search bar
    const inChatBtn = document.getElementById('wa-inchat-search-btn');
    const inChatBar = document.getElementById('wa-inchat-search-bar');
    const inChatInput = document.getElementById('wa-inchat-search-input');
    const inChatClear = document.getElementById('wa-inchat-clear');
    if (inChatBtn && inChatBar && inChatInput) {
      inChatBtn.addEventListener('click', () => {
        const open = inChatBar.hidden;
        inChatBar.hidden = !open;
        inChatBtn.setAttribute('aria-expanded', String(open));
        if (open) inChatInput.focus();
      });
      inChatInput.addEventListener('input', () => {
        const q = inChatInput.value.trim().toLowerCase();
        waFeed.querySelectorAll('.wa-msg').forEach((msg) => {
          const t = msg.dataset.msgText || '';
          const hit = !q || t.includes(q);
          (msg.closest('.wa-msg-row') || msg).hidden = !hit;
          msg.classList.toggle('is-match', Boolean(q && hit));
        });
      });
      if (inChatClear) {
        inChatClear.addEventListener('click', () => {
          inChatInput.value = '';
          inChatBar.hidden = true;
          inChatBtn.setAttribute('aria-expanded', 'false');
          waFeed.querySelectorAll('.wa-msg').forEach((msg) => {
            (msg.closest('.wa-msg-row') || msg).hidden = false;
            msg.classList.remove('is-match');
          });
        });
      }
    }
  }
}

// Navbar Tab Pill Glide Animation (Desktop .pill-nav + Mobile .mobile-bottom-dock)
(() => {
  const initNavGlide = (navEl, storageKey) => {
    if (!navEl) return;
    const links = Array.from(navEl.querySelectorAll('a[href]'));
    if (!links.length) return;

    const pill = document.createElement('span');
    pill.className = 'nav-glide-pill lime-glow-active';
    pill.setAttribute('aria-hidden', 'true');
    navEl.prepend(pill);
    navEl.classList.add('has-glide');

    const getMetrics = (el) => {
      if (!el) return null;
      const w = el.offsetWidth;
      const h = el.offsetHeight;
      if (w <= 0 || h <= 0) return null;
      return { x: el.offsetLeft, y: el.offsetTop, w, h };
    };

    const applyBox = (box, animate = true) => {
      if (!box) {
        pill.classList.remove('is-visible');
        return;
      }
      if (!animate) pill.classList.add('no-anim');
      else pill.classList.remove('no-anim');
      pill.style.width = `${box.w}px`;
      pill.style.height = `${box.h}px`;
      pill.style.transform = `translate3d(${box.x}px, ${box.y}px, 0)`;
      pill.classList.add('is-visible');
      if (!animate) {
        void pill.offsetWidth;
        pill.classList.remove('no-anim');
      }
    };

    const activeIdx = links.findIndex((a) => a.classList.contains('active'));
    const activeLink = activeIdx >= 0 ? links[activeIdx] : null;
    const targetBox = getMetrics(activeLink);

    let consumedPrev = null;
    try {
      const raw = sessionStorage.getItem(storageKey);
      if (raw) {
        sessionStorage.removeItem(storageKey);
        consumedPrev = JSON.parse(raw);
      }
    } catch (_) {}

    const reduceMotion = document.documentElement.hasAttribute('data-reduce-motion')
      || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    if (
      !reduceMotion
      && targetBox
      && consumedPrev
      && typeof consumedPrev.fromIdx === 'number'
      && consumedPrev.fromIdx >= 0
      && consumedPrev.fromIdx !== activeIdx
      && links[consumedPrev.fromIdx]
    ) {
      const fromBox = getMetrics(links[consumedPrev.fromIdx]);
      const elapsed = Math.max(0, Date.now() - (Number(consumedPrev.ts) || 0));
      const GLIDE_MS = 340;
      if (fromBox && elapsed < GLIDE_MS) {
        const t = Math.min(1, elapsed / GLIDE_MS);
        const startBox = {
          x: fromBox.x + (targetBox.x - fromBox.x) * t,
          y: fromBox.y + (targetBox.y - fromBox.y) * t,
          w: fromBox.w + (targetBox.w - fromBox.w) * t,
          h: fromBox.h + (targetBox.h - fromBox.h) * t,
        };
        applyBox(startBox, false);
        requestAnimationFrame(() => applyBox(targetBox, true));
      } else {
        applyBox(targetBox, false);
      }
    } else if (targetBox) {
      applyBox(targetBox, false);
    }

    links.forEach((link, idx) => {
      link.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const curIdx = links.findIndex((a) => a.classList.contains('active'));
        try {
          sessionStorage.setItem(storageKey, JSON.stringify({
            fromIdx: curIdx,
            toIdx: idx,
            ts: Date.now(),
          }));
        } catch (_) {}

        links.forEach((a) => a.classList.toggle('active', a === link));
        const destBox = getMetrics(link);
        if (destBox) applyBox(destBox, !reduceMotion);
      });
    });

    if (window.ResizeObserver) {
      const ro = new ResizeObserver(() => {
        const cur = links.find((a) => a.classList.contains('active'));
        applyBox(getMetrics(cur), false);
      });
      ro.observe(navEl);
    }
  };

  initNavGlide(document.querySelector('.topbar nav.pill-nav'), 'uiu_glide_topbar');
  initNavGlide(document.querySelector('nav.mobile-bottom-dock'), 'uiu_glide_dock');
})();

// Page-to-Page Smooth Navigation & Delayed Skeleton Shimmer Loader (only on delay)
const pageSkeleton = document.getElementById('page-skeleton');
if (pageSkeleton) {
  let delayTimer = null;
  let hideFailTimer = null;
  const SKELETON_DELAY_MS = 240;

  const schedulePageSkeleton = () => {
    clearTimeout(delayTimer);
    clearTimeout(hideFailTimer);
    document.body.classList.add('is-leaving');
    delayTimer = setTimeout(() => {
      document.body.classList.add('is-navigating');
      pageSkeleton.hidden = false;
      hideFailTimer = setTimeout(() => {
        document.body.classList.remove('is-leaving', 'is-navigating');
        pageSkeleton.hidden = true;
      }, 10000);
    }, SKELETON_DELAY_MS);
  };

  const hidePageSkeleton = () => {
    clearTimeout(delayTimer);
    clearTimeout(hideFailTimer);
    document.body.classList.remove('is-leaving', 'is-navigating');
    pageSkeleton.hidden = true;
  };

  window.addEventListener('pageshow', hidePageSkeleton);
  window.addEventListener('pagehide', hidePageSkeleton);

  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
      return;
    }
    const link = e.target.closest('a[href]');
    if (!link) return;
    if (link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const rawHref = link.getAttribute('href') || '';
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) {
      return;
    }
    try {
      const dest = new URL(link.href, window.location.href);
      if (dest.origin !== window.location.origin) return;
      if (dest.searchParams.get('format') === 'pdf' || dest.pathname.includes('cv-download')) return;
      if (dest.pathname === window.location.pathname && dest.search === window.location.search && dest.hash) return;
      schedulePageSkeleton();
    } catch (_) {}
  });

  document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    const form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    if (
      form.id === 'wa-send-form'
      || form.classList.contains('js-live-conn-form')
      || form.classList.contains('js-confirm-action')
    ) {
      return;
    }
    if (form.target && form.target !== '_self') return;
    const action = form.getAttribute('action') || '';
    if (action.includes('format=pdf')) return;
    schedulePageSkeleton();
  });
}

// Facebook-style Notification Dropdown Panel (AJAX fetch, groups, mark-read, 3-dot settings)
window.syncUnreadMessagesUI = (count) => {
  const n = Math.max(0, Number(count) || 0);
  const badge = document.getElementById('msg-badge');
  const link = document.getElementById('nav-msg-link');
  if (badge) {
    badge.hidden = n === 0;
    badge.textContent = n > 99 ? '99+' : String(n);
  }
  if (link) {
    link.setAttribute('aria-label', n > 0 ? `Messages (${n} unread)` : 'Messages');
  }
};

const notifDropdown = document.getElementById('notif-dropdown');
const notifBellBtn = document.getElementById('notif-bell-btn');
const notifPanel = document.getElementById('notif-panel');
const notifListEl = document.getElementById('notif-list');
const notifBellBadge = document.getElementById('notif-bell-badge');
const notifHeaderCount = document.getElementById('notif-header-count');
const notifFilterTabs = document.querySelectorAll('[data-notif-filter]');
const notifMoreBtn = document.getElementById('notif-more-btn');
const notifMoreMenu = document.getElementById('notif-more-menu');
const notifMarkAllBtn = document.getElementById('notif-mark-all-btn');
const notifOpenSettingsBtn = document.getElementById('notif-open-settings-btn');
const notifCloseSettingsBtn = document.getElementById('notif-close-settings-btn');
const notifSettingsPane = document.getElementById('notif-settings-pane');
const notifPrefInputs = document.querySelectorAll('[data-notif-pref]');
const notifSettingsStatus = document.getElementById('notif-settings-status');

if (notifDropdown && notifBellBtn && notifPanel && notifListEl) {
  let activeFilter = 'all';
  let loadedItems = [];
  let isLoading = false;
  let lastUnreadCount = Number(notifHeaderCount ? notifHeaderCount.textContent : 0) || 0;
  const csrfToken = notifPanel.dataset.csrf || '';

  const TYPE_ICONS = {
    connection: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>',
    like: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>',
    comment: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
    mention: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"/></svg>',
    job: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>',
    research: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"/><path d="M10 3v6l-4.5 7.5A2 2 0 0 0 7.2 20h9.6a2 2 0 0 0 1.7-3.5L14 9V3"/></svg>',
    alumni_faculty: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>',
    event: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
  };

  const syncUnreadUI = (count) => {
    lastUnreadCount = Math.max(0, Number(count) || 0);
    if (notifBellBadge) {
      notifBellBadge.hidden = lastUnreadCount === 0;
      notifBellBadge.textContent = lastUnreadCount > 99 ? '99+' : String(lastUnreadCount);
    }
    if (notifHeaderCount) {
      notifHeaderCount.hidden = lastUnreadCount === 0;
      notifHeaderCount.textContent = String(lastUnreadCount);
    }
    notifBellBtn.setAttribute(
      'aria-label',
      lastUnreadCount > 0 ? `Notifications (${lastUnreadCount} unread)` : 'Notifications'
    );
  };

  const renderLoadingSkeleton = () => {
    notifListEl.innerHTML = Array.from({ length: 4 }, () => `
      <div class="notif-sk-row" aria-hidden="true">
        <div class="sk-avatar notif-sk-avatar"></div>
        <div class="sk-col">
          <div class="sk-line sk-w85"></div>
          <div class="sk-line sk-w45"></div>
        </div>
      </div>
    `).join('');
  };

  const renderItems = () => {
    const filtered = activeFilter === 'unread'
      ? loadedItems.filter((item) => item.is_unread)
      : loadedItems;

    if (!filtered.length) {
      notifListEl.innerHTML = `
        <div class="notif-empty">
          <strong>${activeFilter === 'unread' ? 'No unread notifications' : 'You are all caught up'}</strong>
          <span>${activeFilter === 'unread' ? 'Switch to All to see earlier updates.' : 'New connection requests, reactions, comments, and opportunities will appear here.'}</span>
        </div>
      `;
      return;
    }

    const groupOrder = [
      ['new', 'New'],
      ['today', 'Today'],
      ['earlier', 'Earlier'],
    ];

    const frag = document.createDocumentFragment();
    groupOrder.forEach(([groupKey, groupTitle]) => {
      const groupItems = filtered.filter((item) => item.group === groupKey);
      if (!groupItems.length) return;

      const heading = document.createElement('div');
      heading.className = 'notif-group-head';
      heading.textContent = groupTitle;
      frag.appendChild(heading);

      groupItems.forEach((item) => {
        const a = document.createElement('a');
        a.href = item.target_url || 'index.php?page=feed';
        a.className = `notif-item${item.is_unread ? ' is-unread' : ''}`;
        a.dataset.notifId = String(item.id);

        const avatarWrap = document.createElement('div');
        avatarWrap.className = 'notif-avatar-wrap';
        if (item.actor_photo) {
          const img = document.createElement('img');
          img.src = item.actor_photo;
          img.alt = item.actor_name || 'Member';
          img.className = 'notif-avatar';
          avatarWrap.appendChild(img);
        } else {
          const av = document.createElement('span');
          av.className = 'notif-avatar';
          av.textContent = item.actor_initial || 'U';
          avatarWrap.appendChild(av);
        }

        const badge = document.createElement('span');
        const iconType = TYPE_ICONS[item.icon_type] ? item.icon_type : 'comment';
        badge.className = `notif-type-badge notif-type-${iconType}`;
        badge.setAttribute('aria-hidden', 'true');
        badge.innerHTML = TYPE_ICONS[iconType];
        avatarWrap.appendChild(badge);

        const bodyWrap = document.createElement('div');
        bodyWrap.className = 'notif-item-body';
        const msg = document.createElement('p');
        msg.className = 'notif-item-msg';
        msg.textContent = item.body;
        const meta = document.createElement('div');
        meta.className = 'notif-item-meta';
        const timeSpan = document.createElement('span');
        timeSpan.textContent = item.time_ago || 'Recently';
        meta.appendChild(timeSpan);
        if (item.actor_role && (item.actor_role === 'alumni' || item.actor_role === 'faculty')) {
          const roleTag = document.createElement('span');
          roleTag.className = 'notif-role-tag';
          roleTag.textContent = item.actor_role;
          meta.appendChild(roleTag);
        }
        bodyWrap.append(msg, meta);

        a.append(avatarWrap, bodyWrap);

        if (item.is_unread) {
          const dot = document.createElement('span');
          dot.className = 'notif-unread-dot';
          dot.setAttribute('aria-label', 'Unread notification');
          a.appendChild(dot);
        }

        a.addEventListener('click', (e) => {
          e.preventDefault();
          const rawUrl = item.target_url || a.getAttribute('href') || 'index.php?page=feed';
          const destUrl = rawUrl.startsWith('?') ? `index.php${rawUrl}` : rawUrl;
          if (item.is_unread) {
            item.is_unread = false;
            syncUnreadUI(Math.max(0, lastUnreadCount - 1));
            fetch('api/notifications.php', {
              method: 'POST',
              credentials: 'same-origin',
              keepalive: true,
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
              },
              body: JSON.stringify({ op: 'mark_read', id: item.id, csrf: csrfToken }),
            }).catch(() => {});
          }
          try {
            const dest = new URL(destUrl, window.location.href);
            const cur = new URL(window.location.href);
            if (dest.pathname === cur.pathname && dest.search === cur.search && dest.hash) {
              const targetEl = document.getElementById(dest.hash.slice(1));
              closePanel();
              if (targetEl) {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetEl.classList.add('notif-scroll-highlight');
                setTimeout(() => targetEl.classList.remove('notif-scroll-highlight'), 2200);
                return;
              }
            }
          } catch (_) {}
          window.location.assign(destUrl);
        });

        frag.appendChild(a);
      });
    });

    notifListEl.innerHTML = '';
    notifListEl.appendChild(frag);
  };

  const syncPrefsUI = (prefs) => {
    if (!prefs) return;
    notifPrefInputs.forEach((inp) => {
      const key = inp.dataset.notifPref;
      if (Object.prototype.hasOwnProperty.call(prefs, key)) {
        inp.checked = Boolean(prefs[key]);
      }
    });
  };

  const fetchNotifications = async (showSpinner = false) => {
    if (isLoading) return;
    isLoading = true;
    if (showSpinner && !loadedItems.length) {
      renderLoadingSkeleton();
    }
    try {
      const res = await fetch('api/notifications.php?filter=all&limit=40', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const json = await res.json();
      if (json && json.success && json.data) {
        loadedItems = Array.isArray(json.data.notifications) ? json.data.notifications : [];
        syncUnreadUI(json.data.unread_count);
        if (typeof json.data.unread_messages_count === 'number') {
          window.syncUnreadMessagesUI(json.data.unread_messages_count);
        }
        syncPrefsUI(json.data.prefs);
        if (!notifPanel.hidden) {
          renderItems();
        }
      }
    } catch (_) {
      if (!notifPanel.hidden && !loadedItems.length) {
        notifListEl.innerHTML = '<div class="notif-empty"><strong>Unable to load notifications</strong><span>Check your connection and try again.</span></div>';
      }
    } finally {
      isLoading = false;
    }
  };

  const closeMoreMenu = () => {
    if (notifMoreMenu) notifMoreMenu.hidden = true;
    if (notifMoreBtn) notifMoreBtn.setAttribute('aria-expanded', 'false');
  };

  const closePanel = () => {
    notifPanel.hidden = true;
    notifBellBtn.setAttribute('aria-expanded', 'false');
    notifBellBtn.classList.remove('is-open');
    closeMoreMenu();
  };

  const openPanel = () => {
    const themeMenuEl = document.getElementById('theme-menu');
    const themeMenuBtnEl = document.getElementById('theme-menu-btn');
    if (themeMenuEl && !themeMenuEl.hidden) {
      themeMenuEl.hidden = true;
      if (themeMenuBtnEl) themeMenuBtnEl.setAttribute('aria-expanded', 'false');
    }
    notifPanel.hidden = false;
    notifBellBtn.setAttribute('aria-expanded', 'true');
    notifBellBtn.classList.add('is-open');
    if (notifSettingsPane) notifSettingsPane.hidden = true;
    notifListEl.hidden = false;
    if (loadedItems.length) {
      renderItems();
    } else {
      renderLoadingSkeleton();
    }
    fetchNotifications(true);
  };

  notifBellBtn.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    if (notifPanel.hidden) {
      openPanel();
    } else {
      closePanel();
    }
  });

  notifFilterTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      activeFilter = tab.dataset.notifFilter === 'unread' ? 'unread' : 'all';
      notifFilterTabs.forEach((t) => {
        const active = t === tab;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      if (notifSettingsPane) notifSettingsPane.hidden = true;
      notifListEl.hidden = false;
      renderItems();
    });
  });

  if (notifMoreBtn && notifMoreMenu) {
    notifMoreBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = notifMoreMenu.hidden;
      notifMoreMenu.hidden = !willOpen;
      notifMoreBtn.setAttribute('aria-expanded', String(willOpen));
    });
  }

  if (notifMarkAllBtn) {
    notifMarkAllBtn.addEventListener('click', async () => {
      closeMoreMenu();
      loadedItems.forEach((it) => { it.is_unread = false; it.group = it.group === 'new' ? 'today' : it.group; });
      syncUnreadUI(0);
      renderItems();
      try {
        await fetch('api/notifications.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({ op: 'mark_all_read', csrf: csrfToken }),
        });
      } catch (_) {}
    });
  }

  if (notifOpenSettingsBtn && notifSettingsPane && notifCloseSettingsBtn) {
    notifOpenSettingsBtn.addEventListener('click', () => {
      closeMoreMenu();
      notifListEl.hidden = true;
      notifSettingsPane.hidden = false;
    });
    notifCloseSettingsBtn.addEventListener('click', () => {
      notifSettingsPane.hidden = true;
      notifListEl.hidden = false;
    });
    notifPrefInputs.forEach((inp) => {
      inp.addEventListener('change', async () => {
        const prefs = {};
        notifPrefInputs.forEach((p) => { prefs[p.dataset.notifPref] = p.checked; });
        if (notifSettingsStatus) notifSettingsStatus.textContent = 'Saving...';
        try {
          const r = await fetch('api/notifications.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ op: 'save_prefs', prefs, csrf: csrfToken }),
          });
          const j = await r.json();
          if (notifSettingsStatus) {
            notifSettingsStatus.textContent = (j && j.success) ? 'Preferences saved.' : 'Could not save.';
          }
        } catch (_) {
          if (notifSettingsStatus) notifSettingsStatus.textContent = 'Could not save.';
        }
      });
    });
  }

  document.addEventListener('click', (e) => {
    if (notifMoreMenu && !notifMoreMenu.hidden && !notifMoreMenu.contains(e.target) && e.target !== notifMoreBtn) {
      closeMoreMenu();
    }
    if (!notifPanel.hidden && !notifDropdown.contains(e.target)) {
      closePanel();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !notifPanel.hidden) {
      closePanel();
      notifBellBtn.focus();
    }
  });

  window.addEventListener('pageshow', () => fetchNotifications(false));
  window.addEventListener('focus', () => fetchNotifications(false));
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) fetchNotifications(false);
  });
  setInterval(() => fetchNotifications(false), 4000);
}

// ---------------------------------------------------------------------------
// Collaboration Multi-Select Filter Menubar
// ---------------------------------------------------------------------------
(() => {
  const wrap = document.getElementById('collab-filter-wrap');
  const btn = document.getElementById('collab-filter-btn');
  const menu = document.getElementById('collab-filter-menu');
  if (!wrap || !btn || !menu) return;

  const setOpen = (open) => {
    menu.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.classList.toggle('is-open', open);
  };

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    setOpen(menu.hidden);
  });
  document.addEventListener('click', (e) => {
    if (!menu.hidden && !wrap.contains(e.target)) {
      setOpen(false);
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !menu.hidden) {
      setOpen(false);
      btn.focus();
    }
  });
})();

// ---------------------------------------------------------------------------
// Visited Profile "Connected" Menu + Confirmation & Report Dialogs
// ---------------------------------------------------------------------------
(() => {
  const reportModal = document.getElementById('up-report-modal');
  const confirmModal = document.getElementById('up-confirm-modal');
  const confirmTitle = document.getElementById('up-confirm-title');
  const confirmMsg = document.getElementById('up-confirm-msg');
  const confirmProceedBtn = document.getElementById('up-confirm-proceed');
  let pendingConfirmForm = null;

  const closeModal = () => {
    if (reportModal) reportModal.hidden = true;
  };
  const openModal = () => {
    if (!reportModal) return;
    reportModal.hidden = false;
    const firstRadio = reportModal.querySelector('input[type="radio"]');
    if (firstRadio) firstRadio.focus();
  };
  const closeConfirm = () => {
    if (confirmModal) confirmModal.hidden = true;
    pendingConfirmForm = null;
  };
  const openConfirm = (form) => {
    if (!confirmModal || !confirmProceedBtn) return false;
    pendingConfirmForm = form;
    if (confirmTitle) confirmTitle.textContent = form.dataset.confirmTitle || 'Confirm action';
    if (confirmMsg) confirmMsg.textContent = form.dataset.confirmMessage || 'Are you sure you want to proceed?';
    confirmProceedBtn.textContent = form.dataset.confirmOk || 'Confirm';
    confirmProceedBtn.classList.toggle('is-danger-btn', form.dataset.confirmTone === 'danger');
    confirmModal.hidden = false;
    confirmProceedBtn.focus();
    return true;
  };

  document.addEventListener('submit', (e) => {
    const form = e.target.closest('form.js-confirm-action');
    if (!form) return;
    if (form.dataset.confirmed === '1') {
      delete form.dataset.confirmed;
      return;
    }
    e.preventDefault();
    const connMenu = document.getElementById('up-conn-menu');
    if (connMenu) connMenu.hidden = true;
    if (!openConfirm(form)) {
      if (window.confirm(form.dataset.confirmMessage || 'Are you sure?')) {
        form.dataset.confirmed = '1';
        form.submit();
      }
    }
  });

  if (confirmProceedBtn) {
    confirmProceedBtn.addEventListener('click', () => {
      const f = pendingConfirmForm;
      closeConfirm();
      if (f) {
        f.dataset.confirmed = '1';
        f.submit();
      }
    });
  }

  document.addEventListener('click', (e) => {
    const connBtn = e.target.closest('#up-conn-menu-btn');
    const connMenu = document.getElementById('up-conn-menu');
    const connWrap = document.getElementById('up-conn-menu-wrap');

    if (connBtn && connMenu) {
      e.stopPropagation();
      const willOpen = connMenu.hidden;
      connMenu.hidden = !willOpen;
      connBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      return;
    }

    if (connMenu && !connMenu.hidden && connWrap && !connWrap.contains(e.target)) {
      connMenu.hidden = true;
      const b = document.getElementById('up-conn-menu-btn');
      if (b) b.setAttribute('aria-expanded', 'false');
    }

    if (e.target.closest('#up-open-report-btn')) {
      if (connMenu) connMenu.hidden = true;
      openModal();
      return;
    }

    if (e.target.closest('#up-report-close') || e.target.closest('#up-report-cancel') || e.target === reportModal) {
      closeModal();
    }
    if (e.target.closest('#up-confirm-close') || e.target.closest('#up-confirm-cancel') || e.target === confirmModal) {
      closeConfirm();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const connMenu = document.getElementById('up-conn-menu');
      if (connMenu && !connMenu.hidden) {
        connMenu.hidden = true;
        const b = document.getElementById('up-conn-menu-btn');
        if (b) {
          b.setAttribute('aria-expanded', 'false');
          b.focus();
        }
      }
      if (reportModal && !reportModal.hidden) {
        closeModal();
      }
      if (confirmModal && !confirmModal.hidden) {
        closeConfirm();
      }
    }
  });
})();

// ---------------------------------------------------------------------------
// Post 3-Dot Menu (Save, Edit, Privacy, Archive, Delete, Report, Fav, Mute)
// ---------------------------------------------------------------------------
(() => {
  const editModal = document.getElementById('post-edit-modal');
  const privacyModal = document.getElementById('post-privacy-modal');
  const reportModal = document.getElementById('post-report-modal');

  const closeAllPostMenus = (exceptMenu = null) => {
    document.querySelectorAll('.post-more-menu').forEach((m) => {
      if (m !== exceptMenu && !m.hidden) {
        m.hidden = true;
        const wrap = m.closest('.post-more-wrap');
        const btn = wrap ? wrap.querySelector('.post-more-btn') : null;
        if (btn) btn.setAttribute('aria-expanded', 'false');
      }
    });
  };

  const closeModals = () => {
    if (editModal) editModal.hidden = true;
    if (privacyModal) privacyModal.hidden = true;
    if (reportModal) reportModal.hidden = true;
  };

  document.addEventListener('click', (e) => {
    const moreBtn = e.target.closest('.post-more-btn');
    if (moreBtn) {
      e.stopPropagation();
      const wrap = moreBtn.closest('.post-more-wrap');
      const menu = wrap ? wrap.querySelector('.post-more-menu') : null;
      if (!menu) return;
      const willOpen = menu.hidden;
      closeAllPostMenus(menu);
      menu.style.transform = '';
      menu.hidden = !willOpen;
      moreBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      if (willOpen) {
        const mr = menu.getBoundingClientRect();
        let shiftX = 0;
        if (mr.left < 10) shiftX = 10 - mr.left;
        else if (mr.right > window.innerWidth - 10) shiftX = (window.innerWidth - 10) - mr.right;
        if (shiftX !== 0) menu.style.transform = `translateX(${shiftX.toFixed(1)}px)`;
      }
      return;
    }

    const editTrigger = e.target.closest('[data-post-edit="1"]');
    if (editTrigger && editModal) {
      closeAllPostMenus();
      const idEl = document.getElementById('post-edit-id');
      const typeEl = document.getElementById('post-edit-type');
      const contentEl = document.getElementById('post-edit-content');
      const retEl = document.getElementById('post-edit-return');
      const profEl = document.getElementById('post-edit-profile');
      if (idEl) idEl.value = editTrigger.dataset.postId || '0';
      if (typeEl) typeEl.value = editTrigger.dataset.postType || 'general';
      if (contentEl) contentEl.value = editTrigger.dataset.postContent || '';
      if (retEl) retEl.value = editTrigger.dataset.returnTo || 'feed';
      if (profEl) profEl.value = editTrigger.dataset.profileId || '0';
      editModal.hidden = false;
      if (contentEl) contentEl.focus();
      return;
    }

    const privTrigger = e.target.closest('[data-post-privacy="1"]');
    if (privTrigger && privacyModal) {
      closeAllPostMenus();
      const idEl = document.getElementById('post-privacy-id');
      const retEl = document.getElementById('post-privacy-return');
      const profEl = document.getElementById('post-privacy-profile');
      const vis = privTrigger.dataset.postVis || 'signed_in_users';
      if (idEl) idEl.value = privTrigger.dataset.postId || '0';
      if (retEl) retEl.value = privTrigger.dataset.returnTo || 'feed';
      if (profEl) profEl.value = privTrigger.dataset.profileId || '0';
      privacyModal.querySelectorAll('input[name="visibility"]').forEach((r) => {
        r.checked = r.value === vis;
      });
      privacyModal.hidden = false;
      return;
    }

    const repTrigger = e.target.closest('[data-post-report="1"]');
    if (repTrigger && reportModal) {
      closeAllPostMenus();
      const idEl = document.getElementById('post-report-id');
      const retEl = document.getElementById('post-report-return');
      const profEl = document.getElementById('post-report-profile');
      const titleEl = document.getElementById('post-report-title');
      if (idEl) idEl.value = repTrigger.dataset.postId || '0';
      if (retEl) retEl.value = repTrigger.dataset.returnTo || 'feed';
      if (profEl) profEl.value = repTrigger.dataset.profileId || '0';
      if (titleEl) {
        const author = repTrigger.dataset.postAuthor || 'member';
        titleEl.textContent = `Report ${author}'s post`;
      }
      reportModal.hidden = false;
      const firstRadio = reportModal.querySelector('input[type="radio"]');
      if (firstRadio) firstRadio.focus();
      return;
    }

    if (
      e.target.closest('#post-edit-close, #post-edit-cancel')
      || e.target === editModal
      || e.target.closest('#post-privacy-close, #post-privacy-cancel')
      || e.target === privacyModal
      || e.target.closest('#post-report-close, #post-report-cancel')
      || e.target === reportModal
    ) {
      closeModals();
      return;
    }

    if (!e.target.closest('.post-more-wrap')) {
      closeAllPostMenus();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllPostMenus();
      closeModals();
    }
  });
})();

// ---------------------------------------------------------------------------
// Global 2-3s Confirmation Popup Helper
// ---------------------------------------------------------------------------
window.showUiuPopup = (() => {
  let hideTimer = null;
  let clearTimer = null;
  return (message, durationMs = 2700) => {
    const el = document.getElementById('uiu-popup-toast');
    const txt = document.getElementById('uiu-popup-text');
    if (!el || !txt || !message) return;
    clearTimeout(hideTimer);
    clearTimeout(clearTimer);
    txt.textContent = String(message);
    el.hidden = false;
    el.classList.remove('is-visible');
    void el.offsetWidth;
    el.classList.add('is-visible');
    hideTimer = setTimeout(() => {
      el.classList.remove('is-visible');
      clearTimer = setTimeout(() => {
        el.hidden = true;
      }, 240);
    }, Math.max(2000, Math.min(3000, Number(durationMs) || 2700)));
  };
})();

// ---------------------------------------------------------------------------
// Real-Time Connection Request & Acceptance Sync (Network + Profile + Search + Feed)
// ---------------------------------------------------------------------------
(() => {
  const netGrid = document.getElementById('network-card-grid');
  const incomingWrap = document.getElementById('network-incoming-wrap');
  const incomingList = document.getElementById('network-incoming-list');
  const incomingCountEl = document.getElementById('net-incoming-count');
  const profileStack = document.getElementById('profile-action-stack');
  const isProfileLive = Boolean(profileStack && profileStack.dataset.profileLive === '1');
  const hasLiveConnForms = Boolean(document.querySelector('form.js-live-conn-form'));

  if (!netGrid && !incomingWrap && !isProfileLive && !hasLiveConnForms) return;

  const firstCsrfInput = document.querySelector('form.js-live-conn-form input[name="csrf"]');
  const csrfToken = (netGrid && netGrid.dataset.csrf)
    || (incomingWrap && incomingWrap.dataset.csrf)
    || (profileStack && profileStack.dataset.csrf)
    || (firstCsrfInput ? firstCsrfInput.value : '')
    || '';

  const esc = (s) => String(s || '').replace(/[&<>"']/g, (ch) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[ch]));

  const buildForm = (actionUrl, fields, btnText, btnClass, extraAttrs = '') => {
    const inputs = Object.entries(fields)
      .map(([k, v]) => `<input type="hidden" name="${esc(k)}" value="${esc(v)}">`)
      .join('');
    return `<form method="post" action="${esc(actionUrl)}" class="js-live-conn-form" ${extraAttrs}>`
      + `<input type="hidden" name="csrf" value="${esc(csrfToken)}">`
      + `${inputs}<button class="${esc(btnClass)}">${esc(btnText)}</button></form>`;
  };

  // In-page session memory so accepted incoming rows stay visible as "Connected"
  // until the user switches pages or refreshes.
  const sessionAcceptedIncoming = new Map();
  const sessionAcceptedUsers = new Set();

  const readIncomingRowData = (row) => {
    if (!row) return null;
    const cid = Number(row.dataset.connId) || 0;
    const uid = Number(row.dataset.incomingUser) || 0;
    if (!cid || !uid) return null;
    const nameLink = row.querySelector('.post-author strong a');
    const name = row.dataset.requesterName || (nameLink ? nameLink.textContent.trim() : 'Member');
    return {
      connection_id: cid,
      requester_id: uid,
      requester_name: name,
      requester_role: row.dataset.requesterRole || 'member',
      initial: row.dataset.initial || name.charAt(0).toUpperCase() || 'U',
      subtitle: row.dataset.subtitle || '',
      department: row.dataset.department || 'UIU',
      profile_url: row.dataset.profileUrl || (nameLink ? nameLink.getAttribute('href') : `index.php?page=profile&id=${uid}`),
    };
  };

  const renderIncomingRowHtml = (ir, acceptedInSession = false) => {
    const roleTxt = ir.requester_role ? ir.requester_role.charAt(0).toUpperCase() + ir.requester_role.slice(1) : 'Member';
    const actionsHtml = acceptedInSession
      ? `<button type="button" class="button small is-connected-btn" disabled>✓ Connected</button>`
        + `<form method="post" action="?page=messages"><input type="hidden" name="csrf" value="${esc(csrfToken)}"><input type="hidden" name="op" value="start_direct"><input type="hidden" name="target_id" value="${esc(ir.requester_id)}"><button class="button small soft">Message</button></form>`
      : `${buildForm('?page=network', { op: 'accept', id: ir.connection_id }, 'Accept', 'button small', `data-conn-name="${esc(ir.requester_name)}"`)}`
        + `${buildForm('?page=network', { op: 'reject', id: ir.connection_id }, 'Decline', 'button small outline', `data-conn-name="${esc(ir.requester_name)}"`)}`;

    return `
      <div class="net-incoming-row${acceptedInSession ? ' is-accepted-session' : ''}"
           data-incoming-user="${Number(ir.requester_id)}"
           data-conn-id="${Number(ir.connection_id)}"
           data-requester-name="${esc(ir.requester_name)}"
           data-requester-role="${esc(ir.requester_role)}"
           data-initial="${esc(ir.initial)}"
           data-subtitle="${esc(ir.subtitle)}"
           data-department="${esc(ir.department)}"
           data-profile-url="${esc(ir.profile_url)}">
        <div class="post-author">
          <span class="avatar md">${esc(ir.initial)}</span>
          <div>
            <strong><a href="${esc(ir.profile_url)}">${esc(ir.requester_name)}</a></strong>
            <p class="org">${esc(roleTxt)}${ir.subtitle ? ' · ' + esc(ir.subtitle) : ''} · ${esc(ir.department)}</p>
          </div>
        </div>
        <div class="net-incoming-actions">
          ${actionsHtml}
        </div>
      </div>
    `;
  };

  const renderIncomingSection = (items) => {
    if (!incomingWrap || !incomingList) return;
    if (incomingCountEl) incomingCountEl.textContent = String(items.length);

    const pendingIds = new Set(items.map((it) => Number(it.connection_id)));
    const keptAccepted = [];
    sessionAcceptedIncoming.forEach((savedItem, cid) => {
      if (!pendingIds.has(Number(cid))) {
        keptAccepted.push(savedItem);
      }
    });

    if (!items.length && !keptAccepted.length) {
      incomingWrap.hidden = true;
      incomingList.innerHTML = '';
      return;
    }
    incomingWrap.hidden = false;
    incomingList.innerHTML = [
      ...items.map((ir) => renderIncomingRowHtml(ir, false)),
      ...keptAccepted.map((ir) => renderIncomingRowHtml(ir, true)),
    ].join('');
  };

  const renderNetworkCards = (statuses) => {
    if (!netGrid || !statuses) return;
    netGrid.querySelectorAll('[data-net-card="1"]').forEach((card) => {
      const uid = card.dataset.userId || '';
      const uname = card.dataset.userName || 'Member';
      const info = statuses[uid] || { connection_id: 0, status: 'none' };
      const st = info.status || 'none';
      const cid = Number(info.connection_id) || 0;
      const showSessionConnectedBtn = st === 'accepted' && sessionAcceptedUsers.has(String(uid));
      const renderedSig = `${st}:${cid}:${showSessionConnectedBtn ? '1' : '0'}`;
      if (card.dataset.renderedSig === renderedSig) {
        return;
      }
      card.dataset.renderedSig = renderedSig;
      card.dataset.connStatus = st;
      card.dataset.connId = String(cid);

      const pillSlot = card.querySelector('.net-status-slot');
      if (pillSlot) {
        if (st === 'accepted') pillSlot.innerHTML = '<span class="pill active">Connected</span>';
        else if (st === 'pending_incoming' || st === 'pending_outgoing') pillSlot.innerHTML = '<span class="pill pending">Pending</span>';
        else pillSlot.innerHTML = '';
      }

      const actionsSlot = card.querySelector('.net-conn-actions');
      if (!actionsSlot) return;
      if (st === 'accepted') {
        const msgForm = `<form method="post" action="?page=messages">`
          + `<input type="hidden" name="csrf" value="${esc(csrfToken)}">`
          + `<input type="hidden" name="op" value="start_direct">`
          + `<input type="hidden" name="target_id" value="${esc(uid)}">`
          + `<button class="button small soft">Message</button></form>`;
        actionsSlot.innerHTML = showSessionConnectedBtn
          ? `<button type="button" class="button small is-connected-btn" disabled>✓ Connected</button>${msgForm}`
          : msgForm;
      } else if (st === 'pending_incoming') {
        actionsSlot.innerHTML = buildForm('?page=network', { op: 'accept', id: cid }, 'Accept', 'button small', `data-conn-name="${esc(uname)}"`)
          + buildForm('?page=network', { op: 'reject', id: cid }, 'Decline', 'button small outline', `data-conn-name="${esc(uname)}"`);
      } else if (st === 'pending_outgoing') {
        actionsSlot.innerHTML = buildForm('?page=network', { op: 'cancel', id: cid }, 'Withdraw', 'button small outline', `data-conn-name="${esc(uname)}"`);
      } else {
        actionsSlot.innerHTML = buildForm('?page=network', { op: 'request', target_id: uid }, 'Connect', 'button small', `data-conn-name="${esc(uname)}"`);
      }
    });
  };

  const renderProfileSlot = (profileData) => {
    if (!isProfileLive || !profileData) return;
    const connCountEl = document.getElementById('profile-conn-count');
    if (connCountEl && typeof profileData.connections_count === 'number') {
      connCountEl.textContent = String(profileData.connections_count);
    }
    const slot = document.getElementById('profile-conn-slot');
    if (!slot) return;

    const st = profileData.status || 'none';
    const cid = Number(profileData.connection_id) || 0;
    const pid = Number(profileStack.dataset.profileId) || 0;
    const pName = profileStack.dataset.profileName || 'this member';
    if (profileStack.dataset.connStatus === st && Number(profileStack.dataset.connId || 0) === cid) {
      return;
    }
    profileStack.dataset.connStatus = st;
    profileStack.dataset.connId = String(cid);

    if (st === 'accepted') {
      slot.innerHTML = `
        <div class="up-conn-menu-wrap" id="up-conn-menu-wrap">
          <button type="button" class="up-conn-pill-btn up-conn-btn" id="up-conn-menu-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="up-conn-menu">
            <span>✓ Connected</span>
            <span aria-hidden="true">▾</span>
          </button>
          <div class="up-conn-menu" id="up-conn-menu" role="menu" aria-label="Connection actions" hidden>
            <form method="post" action="?page=network" class="js-confirm-action"
                  data-confirm-title="Disconnect from ${esc(pName)}?"
                  data-confirm-message="You will be removed from each other's connections list. You can send a connection request again later."
                  data-confirm-ok="Disconnect"
                  data-confirm-tone="warn">
              <input type="hidden" name="csrf" value="${esc(csrfToken)}">
              <input type="hidden" name="op" value="disconnect">
              <input type="hidden" name="id" value="${cid}">
              <input type="hidden" name="return_to" value="profile">
              <input type="hidden" name="profile_id" value="${pid}">
              <button type="submit" role="menuitem" class="up-conn-menu-item">Disconnect</button>
            </form>
            <form method="post" action="?page=network" class="js-confirm-action"
                  data-confirm-title="Block ${esc(pName)}?"
                  data-confirm-message="You will disconnect and neither of you will be able to view each other's profile or send messages."
                  data-confirm-ok="Block"
                  data-confirm-tone="danger">
              <input type="hidden" name="csrf" value="${esc(csrfToken)}">
              <input type="hidden" name="op" value="block">
              <input type="hidden" name="target_id" value="${pid}">
              <input type="hidden" name="return_to" value="profile">
              <input type="hidden" name="profile_id" value="${pid}">
              <button type="submit" role="menuitem" class="up-conn-menu-item is-danger">Block</button>
            </form>
            <button type="button" role="menuitem" class="up-conn-menu-item is-warn" id="up-open-report-btn">Report</button>
          </div>
        </div>
      `;
    } else if (st === 'pending_incoming') {
      slot.innerHTML = `<div class="up-conn-split">`
        + buildForm('?page=network', { op: 'accept', id: cid, return_to: 'profile', profile_id: pid }, 'Accept', 'up-conn-pill-btn is-primary', `data-conn-name="${esc(pName)}"`)
        + buildForm('?page=network', { op: 'reject', id: cid, return_to: 'profile', profile_id: pid }, 'Decline', 'up-conn-pill-btn', `data-conn-name="${esc(pName)}"`)
        + `</div>`;
    } else if (st === 'pending_outgoing') {
      slot.innerHTML = `<div class="up-conn-split">`
        + `<span class="pill pending">Pending</span>`
        + buildForm('?page=network', { op: 'cancel', id: cid, return_to: 'profile', profile_id: pid }, 'Withdraw', 'up-conn-pill-btn', `data-conn-name="${esc(pName)}"`)
        + `</div>`;
    } else {
      slot.innerHTML = buildForm('?page=network', { op: 'request', target_id: pid, return_to: 'profile', profile_id: pid }, 'Connect', 'up-conn-pill-btn is-primary', `data-conn-name="${esc(pName)}"`);
    }
  };

  let pollingConn = false;
  const pollConnections = async () => {
    if (pollingConn || (!netGrid && !incomingWrap && !isProfileLive)) return;
    pollingConn = true;
    try {
      const qs = new URLSearchParams();
      if (isProfileLive) qs.set('profile_id', profileStack.dataset.profileId || '0');
      if (netGrid) qs.set('network', '1');
      const r = await fetch(`api/connections.php?${qs.toString()}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const j = await r.json();
      if (!j || !j.success || !j.data) return;
      renderIncomingSection(Array.isArray(j.data.pending_incoming) ? j.data.pending_incoming : []);
      if (netGrid && j.data.network_statuses) renderNetworkCards(j.data.network_statuses);
      if (isProfileLive && j.data.profile) renderProfileSlot(j.data.profile);
    } catch (_) {
    } finally {
      pollingConn = false;
    }
  };

  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('form.js-live-conn-form');
    if (!form) return;
    e.preventDefault();
    const btn = form.querySelector('button');
    if (btn) btn.disabled = true;

    const fd = new FormData(form);
    const op = String(fd.get('op') || '');
    const formCid = Number(fd.get('id') || 0);
    const formTargetId = Number(fd.get('target_id') || 0);
    const formCsrf = String(fd.get('csrf') || csrfToken || '');
    const fallbackName = form.dataset.connName || '';

    // Capture incoming row details before re-rendering if user is accepting
    let preAcceptedRow = null;
    if (op === 'accept' && formCid > 0) {
      const directRow = form.closest('.net-incoming-row')
        || (incomingList ? incomingList.querySelector(`.net-incoming-row[data-conn-id="${formCid}"]`) : null);
      preAcceptedRow = readIncomingRowData(directRow);
    }

    try {
      if (isProfileLive) fd.set('profile_id', profileStack.dataset.profileId || '0');
      if (netGrid) fd.set('network', '1');
      const r = await fetch('api/connections.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-CSRF-Token': formCsrf, Accept: 'application/json' },
        body: fd,
      });
      const j = await r.json();
      if (j && j.success && j.data) {
        const peerInfo = j.data.accepted_peer || j.data.peer || null;
        const peerName = (peerInfo && peerInfo.name) || fallbackName || 'this member';
        const peerUid = (peerInfo && Number(peerInfo.id))
          || (preAcceptedRow && Number(preAcceptedRow.requester_id))
          || formTargetId
          || Number(form.closest('[data-user-id]')?.dataset.userId || 0);

        if (op === 'accept') {
          if (peerUid > 0) sessionAcceptedUsers.add(String(peerUid));
          if (formCid > 0) {
            if (preAcceptedRow) {
              sessionAcceptedIncoming.set(formCid, preAcceptedRow);
            } else if (incomingList) {
              const cardItem = peerUid > 0 ? document.querySelector(`[data-net-card="1"][data-user-id="${peerUid}"]`) : null;
              if (cardItem) {
                sessionAcceptedIncoming.set(formCid, {
                  connection_id: formCid,
                  requester_id: peerUid,
                  requester_name: peerName,
                  requester_role: 'member',
                  initial: peerName.charAt(0).toUpperCase() || 'U',
                  subtitle: '',
                  department: 'UIU',
                  profile_url: `index.php?page=profile&id=${peerUid}`,
                });
              }
            }
          }
          window.showUiuPopup(j.message || `You are now connected with ${peerName}.`, 2700);
        } else if (op === 'request') {
          window.showUiuPopup(j.message || `Connection request sent to ${peerName}.`, 2500);
        } else if (j.message) {
          window.showUiuPopup(j.message, 2400);
        }

        renderIncomingSection(Array.isArray(j.data.pending_incoming) ? j.data.pending_incoming : []);
        if (netGrid && j.data.network_statuses) renderNetworkCards(j.data.network_statuses);
        if (isProfileLive && j.data.profile) renderProfileSlot(j.data.profile);

        // Update standalone search / feed inline cards consistently in place
        const standaloneCard = form.closest('[data-conn-card="1"]');
        if (standaloneCard) {
          const pillSlot = standaloneCard.querySelector('.net-status-slot');
          const actionsSlot = standaloneCard.querySelector('.net-conn-actions');
          if (op === 'accept') {
            if (pillSlot) pillSlot.innerHTML = '<span class="pill active">Connected</span>';
            if (actionsSlot) {
              const msgTarget = peerUid || Number(standaloneCard.dataset.userId || 0);
              actionsSlot.innerHTML = `<button type="button" class="button small is-connected-btn" disabled>✓ Connected</button>`
                + (msgTarget > 0
                  ? `<form method="post" action="?page=messages"><input type="hidden" name="csrf" value="${esc(formCsrf)}"><input type="hidden" name="op" value="start_direct"><input type="hidden" name="target_id" value="${msgTarget}"><button class="button small soft">Message</button></form>`
                  : '');
            }
          } else if (op === 'request') {
            if (pillSlot) pillSlot.innerHTML = '<span class="pill pending">Pending</span>';
            if (actionsSlot) actionsSlot.innerHTML = '<span class="pill pending">Pending</span>';
          }
        } else if (!netGrid && !incomingWrap && !isProfileLive) {
          // Feed "People to connect" cards (update all matching target cards across desktop/mobile rails)
          const matchSel = formTargetId > 0
            ? `form.js-live-conn-form input[name="target_id"][value="${formTargetId}"]`
            : null;
          const formsToUpdate = matchSel
            ? Array.from(document.querySelectorAll(matchSel)).map((inp) => inp.closest('form.js-live-conn-form')).filter(Boolean)
            : [form];
          formsToUpdate.forEach((f) => {
            if (op === 'accept') {
              f.outerHTML = '<button type="button" class="button small is-connected-btn" disabled>✓ Connected</button>';
            } else if (op === 'request') {
              f.outerHTML = '<span class="pill pending">Pending</span>';
            }
          });
        }
      } else {
        form.submit();
      }
    } catch (_) {
      form.submit();
    } finally {
      if (btn && btn.isConnected) btn.disabled = false;
    }
  });

  if (netGrid || incomingWrap || isProfileLive) {
    window.addEventListener('focus', pollConnections);
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) pollConnections();
    });
    setInterval(pollConnections, 4000);
  }
})();
