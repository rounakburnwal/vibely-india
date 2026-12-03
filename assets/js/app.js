document.documentElement.classList.add('js-ready');

window.addEventListener('pageshow', () => {
    document.body.classList.add('page-in');
});

document.querySelectorAll('a[href]:not([target])').forEach((link) => {
    link.addEventListener('click', () => {
        document.body.classList.add('page-out');
    });
});

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    window.setTimeout(() => toast.classList.add('visible'), 20);
    window.setTimeout(() => {
        toast.classList.remove('visible');
        window.setTimeout(() => toast.remove(), 220);
    }, 2600);
}

function confirmInline(message, options = {}) {
    return new Promise((resolve) => {
        const needsReason = options.needsReason === true;
        const placeholder = options.placeholder || 'Reason';
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop confirm-backdrop';
        backdrop.innerHTML = `
            <article class="confirm-card" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
                <div class="confirm-icon" aria-hidden="true">!</div>
                <p class="confirm-kicker">Confirm action</p>
                <h2 id="confirm-title">${escapeHtml(message)}</h2>
                <p class="confirm-copy">This action will be applied immediately after you continue.</p>
                ${needsReason ? `<label class="confirm-reason-wrap"><span>Reason</span><textarea class="confirm-reason-input" placeholder="${escapeHtml(placeholder)}" rows="3"></textarea></label>` : ''}
                <div class="confirm-actions">
                    <button class="confirm-button confirm-cancel" type="button" data-confirm-no>Cancel</button>
                    <button class="confirm-button confirm-continue" type="button" data-confirm-yes>Continue</button>
                </div>
            </article>
        `;
        document.body.appendChild(backdrop);
        const reasonInput = backdrop.querySelector('.confirm-reason-input');
        backdrop.querySelector('[data-confirm-no]').addEventListener('click', () => {
            backdrop.remove();
            resolve({ ok: false, reason: '' });
        });
        backdrop.querySelector('[data-confirm-yes]').addEventListener('click', () => {
            const reason = reasonInput ? reasonInput.value.trim() : '';
            if (needsReason && reason === '') {
                reasonInput?.focus();
                reasonInput?.setAttribute('aria-invalid', 'true');
                return;
            }
            backdrop.remove();
            resolve({ ok: true, reason });
        });
        if (reasonInput) {
            window.setTimeout(() => reasonInput.focus(), 30);
        }
    });
}

document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = form.getAttribute('data-confirm') || 'Continue with this action?';
        const needsReason = form.getAttribute('data-confirm-reason') === '1';
        const placeholder = form.getAttribute('data-confirm-placeholder') || 'Reason';
        const result = await confirmInline(message, { needsReason, placeholder });
        if (result.ok) {
            if (needsReason) {
                let noteInput = form.querySelector('input[name="note"], textarea[name="note"]');
                if (!noteInput) {
                    noteInput = document.createElement('input');
                    noteInput.type = 'hidden';
                    noteInput.name = 'note';
                    form.appendChild(noteInput);
                }
                noteInput.value = result.reason;
            }
            form.removeAttribute('data-confirm');
            form.submit();
        }
    });
});

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented || form.dataset.ajaxChat !== undefined || form.dataset.confirm !== undefined) {
            return;
        }
        const button = form.querySelector('button[type="submit"][data-loading-label], button[type="submit"].primary');
        if (button) {
            button.dataset.originalLabel = button.textContent;
            button.textContent = button.dataset.loadingLabel || 'Loading';
            button.disabled = true;
        }
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const field = button.closest('.password-field');
    const input = field?.querySelector('[data-password-input]');
    if (!input) {
        return;
    }

    button.addEventListener('click', () => {
        const visible = input.getAttribute('type') === 'text';
        input.setAttribute('type', visible ? 'password' : 'text');
        button.textContent = visible ? 'Show' : 'Hide';
        button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
        button.setAttribute('aria-pressed', visible ? 'false' : 'true');
        input.focus({ preventScroll: true });
    });
});

function normalizeIndianMobileDigits(value) {
    const digits = String(value || '').replace(/\D+/g, '');
    const nationalNumber = digits.length > 10 && digits.startsWith('91')
        ? digits.slice(2)
        : digits.length > 10 && digits.startsWith('0')
            ? digits.slice(1)
            : digits;
    return nationalNumber.slice(0, 10);
}

document.querySelectorAll('[data-indian-phone-input]').forEach((input) => {
    const sync = () => {
        const cleaned = normalizeIndianMobileDigits(input.value);
        if (input.value !== cleaned) {
            input.value = cleaned;
        }
        input.setCustomValidity('');
    };

    input.addEventListener('input', sync);
    input.addEventListener('paste', () => window.setTimeout(sync, 0));
    input.addEventListener('invalid', () => {
        input.setCustomValidity(
            input.value
                ? 'Enter a valid 10-digit Indian mobile number.'
                : 'Enter your 10-digit Indian mobile number.'
        );
    });
});

document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    const target = document.getElementById(input.dataset.preview);
    if (!target) {
        return;
    }

    input.addEventListener('change', () => {
        target.innerHTML = '';
        Array.from(input.files || []).slice(0, 6).forEach((file) => {
            if (!file.type.startsWith('image/')) {
                return;
            }
            const wrapper = document.createElement('div');
            wrapper.className = 'photo-review-item skeleton-ready';
            const image = document.createElement('img');
            image.alt = 'Selected profile preview';
            image.loading = 'lazy';
            image.src = URL.createObjectURL(file);
            image.onload = () => {
                URL.revokeObjectURL(image.src);
                wrapper.classList.remove('skeleton-ready');
            };
            wrapper.appendChild(image);
            target.appendChild(wrapper);
        });
    });
});

document.querySelectorAll('[data-autoscroll]').forEach((element) => {
    element.scrollTop = element.scrollHeight;
});

document.querySelectorAll('[data-modal-close]').forEach((button) => {
    button.addEventListener('click', () => {
        const modal = button.closest('[data-modal]');
        if (modal) {
            modal.remove();
        }
    });
});

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value || '';
    return div.innerHTML;
}

const preJoinModal = document.querySelector('[data-prejoin-modal]');
const preJoinForm = document.querySelector('[data-prejoin-form]');
const preJoinSuccess = document.querySelector('[data-prejoin-success]');
const preJoinError = document.querySelector('[data-prejoin-error]');
const preJoinSubmit = document.querySelector('[data-prejoin-submit]');
const preJoinShare = document.querySelector('[data-prejoin-share]');
const preJoinShareStatus = document.querySelector('[data-prejoin-share-status]');
const preJoinShareUrl = new URL(preJoinForm?.dataset.shareUrl || '.', window.location.href).href;
const preJoinShareText = `Vibely is coming soon \uD83D\uDC9C

A new dating app for real connections, verified profiles, and meaningful conversations.

Join early:
${preJoinShareUrl}`;
let preJoinLead = {
    id: null,
    phone: '',
    email: ''
};

function openPreJoinModal() {
    if (!preJoinModal) {
        return;
    }
    preJoinModal.classList.remove('success-mode');
    if (preJoinForm) {
        preJoinForm.hidden = false;
    }
    if (preJoinSuccess) {
        preJoinSuccess.hidden = true;
    }
    preJoinModal.hidden = false;
    document.body.classList.add('prejoin-open');
    window.setTimeout(() => preJoinModal.classList.add('active'), 20);
    if (preJoinShareStatus) {
        preJoinShareStatus.hidden = true;
        preJoinShareStatus.textContent = '';
    }
    preJoinForm?.querySelector('input[name="name"]')?.focus({ preventScroll: true });
}

function closePreJoinModal() {
    if (!preJoinModal) {
        return;
    }
    preJoinModal.classList.remove('active');
    document.body.classList.remove('prejoin-open');
    window.setTimeout(() => {
        preJoinModal.hidden = true;
    }, 180);
}

document.querySelectorAll('[data-prejoin-open]').forEach((button) => {
    button.addEventListener('click', openPreJoinModal);
});

document.querySelectorAll('[data-prejoin-close]').forEach((button) => {
    button.addEventListener('click', closePreJoinModal);
});

preJoinForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!preJoinForm.dataset.endpoint || !preJoinSubmit) {
        return;
    }

    preJoinError.hidden = true;
    preJoinError.textContent = '';
    preJoinSubmit.disabled = true;
    const originalLabel = preJoinSubmit.textContent;
    preJoinSubmit.textContent = 'Joining...';

    try {
        const response = await fetch(preJoinForm.dataset.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(Object.fromEntries(new FormData(preJoinForm)))
        });
        const payload = await response.json();
        if (!response.ok || !payload.success) {
            throw new Error(payload.message || 'Something went wrong. Please try again.');
        }

        const formData = new FormData(preJoinForm);
        preJoinLead = {
            id: payload.data?.lead_id || null,
            phone: String(formData.get('phone') || ''),
            email: String(formData.get('email') || '')
        };
        if (preJoinShareStatus) {
            preJoinShareStatus.hidden = true;
            preJoinShareStatus.textContent = '';
        }
        preJoinForm.hidden = true;
        preJoinModal?.classList.add('success-mode');
        preJoinSuccess.hidden = false;
    } catch (error) {
        preJoinError.textContent = error.message || 'Something went wrong. Please try again.';
        preJoinError.hidden = false;
    } finally {
        preJoinSubmit.disabled = false;
        preJoinSubmit.textContent = originalLabel;
    }
});

async function trackPreJoinShare() {
    if (!preJoinForm?.dataset.shareEndpoint) {
        return;
    }

    const csrfToken = preJoinForm.querySelector('input[name="csrf_token"]')?.value || '';
    try {
        await fetch(preJoinForm.dataset.shareEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                csrf_token: csrfToken,
                pre_join_lead_id: preJoinLead.id,
                phone: preJoinLead.phone,
                email: preJoinLead.email,
                share_url: preJoinShareUrl,
                share_text: preJoinShareText
            })
        });
    } catch (error) {
        // Sharing must remain optional even if analytics tracking is unavailable.
    }
}

async function copyPreJoinShareText() {
    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(preJoinShareText);
        return;
    }

    const area = document.createElement('textarea');
    area.value = preJoinShareText;
    area.setAttribute('readonly', 'readonly');
    area.style.position = 'fixed';
    area.style.left = '-999px';
    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    area.remove();
}

preJoinShare?.addEventListener('click', async () => {
    if (preJoinShare.disabled) {
        return;
    }

    const originalLabel = preJoinShare.textContent;
    preJoinShare.disabled = true;
    preJoinShare.textContent = 'Sharing...';
    if (preJoinShareStatus) {
        preJoinShareStatus.hidden = true;
        preJoinShareStatus.textContent = '';
    }

    await trackPreJoinShare();

    try {
        if (navigator.share) {
            await navigator.share({
                title: 'Vibely is coming soon',
                text: preJoinShareText
            });
        } else {
            await copyPreJoinShareText();
            if (preJoinShareStatus) {
                preJoinShareStatus.textContent = 'Link copied';
                preJoinShareStatus.hidden = false;
            }
        }
    } catch (error) {
        if (error?.name !== 'AbortError') {
            await copyPreJoinShareText();
            if (preJoinShareStatus) {
                preJoinShareStatus.textContent = 'Link copied';
                preJoinShareStatus.hidden = false;
            }
        }
    } finally {
        preJoinShare.disabled = false;
        preJoinShare.textContent = originalLabel;
    }
});

function renderMessages(list, messages) {
    if (!list) {
        return;
    }

    if (!messages.length) {
        list.innerHTML = '<div class="empty-message">A calm first message beats a loud one.</div>';
        return;
    }

    const nextLast = String(messages[messages.length - 1].id);
    if (list.dataset.lastMessageId === nextLast && list.dataset.renderedCount === String(messages.length)) {
        return;
    }

    const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 90;
    list.dataset.lastMessageId = nextLast;
    list.dataset.renderedCount = String(messages.length);
    list.innerHTML = messages.map((message) => {
        const side = message.mine ? 'mine' : 'theirs';
        const status = message.mine ? ` / ${escapeHtml(message.status || 'delivered')}` : '';
        return `
            <div class="message-bubble ${side}">
                <p>${escapeHtml(message.body)}</p>
                <span>${escapeHtml(message.time)}${status}</span>
            </div>
        `;
    }).join('');
    if (nearBottom) {
        list.scrollTo({ top: list.scrollHeight, behavior: 'smooth' });
    }
}

const messageList = document.querySelector('[data-message-list]');
let pollingDelay = 5000;

async function refreshMessages() {
    if (!messageList || document.hidden) {
        return;
    }

    try {
        const response = await fetch(messageList.dataset.feedUrl, {
            headers: { Accept: 'application/json' }
        });
        const payload = await response.json();
        if (payload.ok) {
            renderMessages(messageList, payload.messages || []);
            pollingDelay = 5000;
        }
    } catch (error) {
        pollingDelay = Math.min(15000, pollingDelay + 2500);
    }
}

if (messageList) {
    const schedulePoll = async () => {
        await refreshMessages();
        window.setTimeout(schedulePoll, pollingDelay);
    };
    schedulePoll();
}

const adminShell = document.querySelector('[data-admin-ui]');
if (adminShell) {
    const adminToast = adminShell.querySelector('[data-admin-toast-box]');
    const adminModal = adminShell.querySelector('[data-admin-modal-box]');
    let adminToastTimer;

    const showAdminToast = (message) => {
        if (!adminToast) {
            return;
        }
        adminToast.textContent = message || 'Preview action only. Phase 2 will connect backend actions.';
        adminToast.classList.add('visible');
        window.clearTimeout(adminToastTimer);
        adminToastTimer = window.setTimeout(() => adminToast.classList.remove('visible'), 2600);
    };

    adminShell.querySelector('[data-admin-menu]')?.addEventListener('click', () => {
        adminShell.classList.toggle('sidebar-open');
    });

    adminShell.querySelectorAll('[data-admin-toast]').forEach((button) => {
        button.addEventListener('click', () => showAdminToast(button.dataset.adminToast));
    });

    adminShell.querySelectorAll('[data-admin-modal]').forEach((button) => {
        button.addEventListener('click', () => {
            if (adminModal) {
                adminModal.hidden = false;
            }
        });
    });

    adminShell.querySelectorAll('[data-admin-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            if (adminModal) {
                adminModal.hidden = true;
            }
        });
    });
}

document.querySelectorAll('[data-ajax-chat]').forEach((form) => {
    const input = form.querySelector('input[name="body"]');
    const typing = form.querySelector('[data-typing-indicator]');
    let typingTimer;

    input?.addEventListener('input', () => {
        if (!typing) {
            return;
        }
        typing.classList.add('active');
        window.clearTimeout(typingTimer);
        typingTimer = window.setTimeout(() => typing.classList.remove('active'), 900);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!input || !input.value.trim()) {
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const response = await fetch(form.action || window.location.href, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' }
            });
            const payload = await response.json();
            if (payload.ok) {
                input.value = '';
                renderMessages(messageList, payload.messages || []);
            } else if (payload.error) {
                showToast(payload.error, 'error');
            }
        } catch (error) {
            form.submit();
        } finally {
            button.disabled = false;
        }
    });
});

window.addEventListener('offline', () => showToast('You are offline. Vibely will retry when connection returns.', 'error'));
window.addEventListener('online', () => showToast('Connection restored.'));

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register(window.VIBELY_SW_URL || '/sw.js').catch(() => {
            // PWA support is progressive enhancement.
        });
    });
}
