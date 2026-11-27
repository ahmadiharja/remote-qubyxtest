@extends('mobile.layouts.app')

@php
    $profileName = $mobileUser?->fullname ?: ($mobileUser?->name ?: 'User');
    $profileInitial = strtoupper(mb_substr($profileName, 0, 1));
    $profileFacility = optional($mobileUser?->facility)->name ?: ($mobileUser?->facility_name ?: 'No facility assigned');
    $profileRole = ucfirst($mobileRole ?: ($mobileUser?->role ?: 'user'));
    $profileTimezone = $mobileUser?->timezone ?: 'UTC';
    $profileEmail = $mobileUser?->email ?: '-';
    $profileUsername = $mobileUser?->name ?: '-';
    $profileSyncUser = $mobileUser?->sync_user ?: '-';
    $profileSyncPass = $mobileUser?->sync_password_raw ?: '-';

    // Role flags for conditional sections
    $dashboardRole = session('role');
    $isUserDashboard = $dashboardRole === 'user';
    $isAdminDashboard = $dashboardRole === 'admin';
    $isSuperDashboard = $dashboardRole === 'super';
@endphp

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Consistent with dashboard light theme */
        .mobile-profile-screen {
            display: grid;
            gap: 0.72rem;
            min-height: calc(100vh - 5rem);
            padding: max(1.1rem, env(safe-area-inset-top)) 20px calc(1rem + env(safe-area-inset-bottom));
        }

        /* Header - matches dashboard pattern */
        .mobile-profile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .mobile-profile-header-left h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: var(--type-page);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            letter-spacing: -0.05em;
            color: #0f172a;
        }

        /* Hero Card - matches dashboard hub style */
        .mobile-profile-hero-card {
            position: relative;
            overflow: hidden;
            border-radius: 1.05rem;
            border: 1px solid rgba(191, 219, 254, 0.45);
            background:
                radial-gradient(circle at top right, rgba(14, 165, 233, 0.18), transparent 34%),
                radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.1), transparent 30%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.94));
            padding: 1rem;
            box-shadow: 0 18px 34px rgba(15, 23, 42, 0.06);
        }

        .mobile-profile-hero-content {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 0.82rem;
            align-items: center;
        }

        .mobile-profile-avatar {
            display: inline-flex;
            width: 3.2rem;
            height: 3.2rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.82rem;
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
            font-size: var(--type-modal);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.25);
        }

        .mobile-profile-hero-info {
            min-width: 0;
        }

        .mobile-profile-hero-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            border-radius: 999px;
            border: 1px solid rgba(191, 219, 254, 0.9);
            background: rgba(255, 255, 255, 0.8);
            padding: 0.3rem 0.6rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #0369a1;
            backdrop-filter: blur(10px);
        }

        .mobile-profile-hero-name {
            margin-top: 0.35rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.03em;
            color: #0f172a;
        }

        .mobile-profile-hero-email {
            margin-top: 0.15rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-profile-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 0.42rem;
            margin-top: 0.62rem;
        }

        .mobile-profile-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.28rem;
            border-radius: 999px;
            border: 1px solid rgba(226, 232, 240, 0.9);
            background: rgba(255, 255, 255, 0.9);
            padding: 0.34rem 0.58rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #334155;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .mobile-profile-chip i {
            color: #0ea5e9;
            font-size: var(--type-caption);
        }

        /* Section Cards - matches dashboard module style */
        .mobile-profile-section {
            border-radius: 0.95rem;
            border: 1px solid rgba(226, 232, 240, 0.9);
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(250, 252, 255, 0.94));
            padding: 0.78rem;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
        }

        .mobile-profile-section-title {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: 0;
            color: #0f172a;
            margin-bottom: 0.42rem;
        }

        .mobile-profile-section-subtitle {
            font-size: var(--type-caption);
            line-height: 1.4;
            color: #64748b;
            margin-bottom: 0.68rem;
        }

        /* Info Rows */
        .mobile-profile-row {
            display: grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            gap: 0.72rem;
            align-items: center;
            min-height: 2.4rem;
            border-top: 1px solid rgba(226, 232, 240, 0.92);
            padding: 0.52rem 0.58rem;
        }

        .mobile-profile-row:first-child {
            border-top: none;
        }

        .mobile-profile-row-label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-profile-row-value {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #0f172a;
        }

        .mobile-profile-row-value.muted {
            color: #64748b;
            font-weight: var(--type-weight-strong);
        }

        /* Sync Credentials Box */
        .mobile-profile-sync-box {
            border-radius: 0.82rem;
            border: 1px dashed rgba(14, 165, 233, 0.35);
            background: rgba(239, 246, 255, 0.6);
            padding: 0.88rem;
        }

        .mobile-profile-sync-header {
            display: flex;
            align-items: center;
            gap: 0.48rem;
            margin-bottom: 0.68rem;
        }

        .mobile-profile-sync-header i {
            color: #0ea5e9;
            font-size: var(--type-body);
        }

        .mobile-profile-sync-header span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #0369a1;
        }

        .mobile-profile-sync-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.68rem;
            padding: 0.42rem 0;
            border-top: 1px solid rgba(191, 219, 254, 0.45);
        }

        .mobile-profile-sync-row:first-of-type {
            border-top: none;
        }

        .mobile-profile-sync-label {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-profile-sync-value {
            display: flex;
            align-items: center;
            gap: 0.42rem;
            font-family: 'Space Mono', monospace;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #0f172a;
            background: rgba(255, 255, 255, 0.8);
            padding: 0.32rem 0.58rem;
            border-radius: 0.42rem;
            border: 1px solid rgba(191, 219, 254, 0.5);
        }

        .mobile-profile-sync-value button {
            background: none;
            border: none;
            color: #0ea5e9;
            font-size: var(--type-caption);
            cursor: pointer;
            padding: 0.15rem;
        }

        /* Action Buttons */
        .mobile-profile-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.58rem;
        }

        .mobile-profile-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.42rem;
            height: 2.65rem;
            border-radius: 0.78rem;
            border: 1px solid rgba(203, 213, 225, 0.74);
            background: rgba(255, 255, 255, 0.94);
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #334155;
            cursor: pointer;
            transition: transform 160ms ease;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        }

        .mobile-profile-btn:active {
            transform: scale(0.98);
        }

        .mobile-profile-btn i {
            color: #0ea5e9;
            font-size: var(--type-small);
        }

        .mobile-profile-btn.primary {
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            border-color: transparent;
            color: white;
        }

        .mobile-profile-btn.primary i {
            color: white;
        }

        /* Bottom Sheet Modal - matches dashboard native menu pattern */
        .mobile-profile-overlay {
            position: fixed;
            inset: 0;
            z-index: 120;
            background: rgba(15, 23, 42, 0.22);
            opacity: 0;
            transition: opacity 260ms ease;
            pointer-events: none;
        }

        .mobile-profile-overlay.open {
            opacity: 1;
            pointer-events: auto;
        }

        .mobile-profile-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            z-index: 130;
            width: 100%;
            max-width: 440px;
            max-height: 85vh;
            transform: translate(-50%, 100%);
            overflow-y: auto;
            border-radius: 24px 24px 0 0;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.96));
            border: 1px solid rgba(226, 232, 240, 0.95);
            box-shadow: 0 -18px 48px rgba(15, 23, 42, 0.22);
            transition: transform 340ms cubic-bezier(0.22, 1, 0.36, 1);
            overscroll-behavior: contain;
            touch-action: pan-y;
        }

        .mobile-profile-sheet::-webkit-scrollbar {
            display: none;
        }

        .mobile-profile-sheet.open {
            transform: translate(-50%, 0);
        }

        .mobile-profile-sheet-handle {
            width: 36px;
            height: 4px;
            margin: 10px auto 6px;
            border-radius: 999px;
            background: #94a3b8;
            opacity: 0.5;
        }

        .mobile-profile-sheet-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 20px 14px;
            border-bottom: 1px solid rgba(226, 232, 240, 0.82);
        }

        .mobile-profile-sheet-head h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            color: #0f172a;
        }

        .mobile-profile-sheet-close {
            display: inline-flex;
            width: 32px;
            height: 32px;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            border: 1px solid rgba(226, 232, 240, 0.9);
            background: rgba(255, 255, 255, 0.9);
            color: #64748b;
            font-size: var(--type-small);
            cursor: pointer;
        }

        .mobile-profile-sheet-body {
            padding: 16px 20px 32px;
        }

        .mobile-profile-field {
            margin-bottom: 16px;
        }

        .mobile-profile-field:last-child {
            margin-bottom: 0;
        }

        .mobile-profile-field label {
            display: block;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 6px;
        }

        .mobile-profile-field input,
        .mobile-profile-field select {
            width: 100%;
            height: 42px;
            border-radius: 12px;
            border: 1px solid rgba(226, 232, 240, 0.9);
            background: rgba(255, 255, 255, 0.9);
            padding: 0 14px;
            font-size: var(--type-body);
            font-weight: var(--type-weight-medium);
            color: #0f172a;
            outline: none;
            transition: border-color 160ms ease;
        }

        .mobile-profile-field input:focus,
        .mobile-profile-field select:focus {
            border-color: #0ea5e9;
        }

        .mobile-profile-divider {
            height: 1px;
            background: rgba(226, 232, 240, 0.9);
            margin: 20px 0;
        }

        .mobile-profile-section-label {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #0ea5e9;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .mobile-profile-section-label i {
            font-size: var(--type-caption);
        }

        .mobile-profile-sheet-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 20px;
        }

        .mobile-profile-sheet-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 44px;
            border-radius: 14px;
            border: 1px solid rgba(203, 213, 225, 0.74);
            background: rgba(255, 255, 255, 0.94);
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            color: #334155;
            cursor: pointer;
            transition: transform 160ms ease;
        }

        .mobile-profile-sheet-btn:active {
            transform: scale(0.98);
        }

        .mobile-profile-sheet-btn.primary {
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            border-color: transparent;
            color: white;
        }

        /* Toast */
        .mobile-profile-toast {
            position: fixed;
            top: 70px;
            left: 50%;
            transform: translateX(-50%) translateY(-20px);
            background: rgba(255, 255, 255, 0.98);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 12px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 300;
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.32, 0.72, 0, 1);
            pointer-events: none;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.12);
        }

        .mobile-profile-toast.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        .mobile-profile-toast i {
            color: #10b981;
            font-size: var(--type-section);
        }

        .mobile-profile-toast span {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #0f172a;
        }
    </style>
@endpush

@section('content')
    <div class="mobile-profile-screen">

        <!-- Header - no button -->
        <div class="mobile-profile-header">
            <div class="mobile-profile-header-left">
                <h1>Profile</h1>
            </div>
        </div>

        <!-- Hero Card -->
        <div class="mobile-profile-hero-card">
            <div class="mobile-profile-hero-content">
                <div class="mobile-profile-avatar">
                    {{ $profileInitial }}
                </div>
                <div class="mobile-profile-hero-info">
                    <div class="mobile-profile-hero-kicker">
                        <i class="fas fa-shield-halved"></i>
                        {{ $profileRole }}
                    </div>
                    <div class="mobile-profile-hero-name">{{ $profileName }}</div>
                    <div class="mobile-profile-hero-email">{{ $profileEmail }}</div>
                </div>
            </div>
            <div class="mobile-profile-chips">
                <div class="mobile-profile-chip">
                    <i class="fas fa-building"></i>
                    {{ $profileFacility }}
                </div>
                <div class="mobile-profile-chip">
                    <i class="fas fa-globe"></i>
                    {{ $profileTimezone }}
                </div>
            </div>
        </div>

        <!-- Account Info Section -->
        <div class="mobile-profile-section">
            <div class="mobile-profile-section-title">Account Information</div>
            <div class="mobile-profile-section-subtitle">Your login credentials and system details</div>

            <div class="mobile-profile-row">
                <div class="mobile-profile-row-label">Username</div>
                <div class="mobile-profile-row-value">{{ $profileUsername }}</div>
            </div>
            <div class="mobile-profile-row">
                <div class="mobile-profile-row-label">Email Address</div>
                <div class="mobile-profile-row-value">{{ $profileEmail }}</div>
            </div>
            <div class="mobile-profile-row">
                <div class="mobile-profile-row-label">Role</div>
                <div class="mobile-profile-row-value">{{ $profileRole }}</div>
            </div>
            <div class="mobile-profile-row">
                <div class="mobile-profile-row-label">Timezone</div>
                <div class="mobile-profile-row-value muted">{{ $profileTimezone }}</div>
            </div>
        </div>

        @unless($isUserDashboard)
        <!-- Sync Credentials Section -->
        <div class="mobile-profile-section">
            <div class="mobile-profile-section-title">Remote Sync Portal</div>
            <div class="mobile-profile-section-subtitle">Use these credentials to connect remote clients</div>

            <div class="mobile-profile-sync-box">
                <div class="mobile-profile-sync-header">
                    <i class="fas fa-server"></i>
                    <span>Server Connection</span>
                </div>

                <div class="mobile-profile-sync-row">
                    <span class="mobile-profile-sync-label">Server URL</span>
                    <div class="mobile-profile-sync-value">
                        <span style="max-width: 140px; overflow: hidden; text-overflow: ellipsis;">{{ url('/') }}</span>
                        <button onclick="copyToClipboard('{{ url('/') }}')">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>

                @if($profileSyncUser && $profileSyncUser !== '-')
                <div class="mobile-profile-sync-row">
                    <span class="mobile-profile-sync-label">Sync User</span>
                    <div class="mobile-profile-sync-value">
                        <span>{{ $profileSyncUser }}</span>
                        <button onclick="copyToClipboard('{{ $profileSyncUser }}')">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                @endif

                @if($profileSyncPass && $profileSyncPass !== '-')
                <div class="mobile-profile-sync-row">
                    <span class="mobile-profile-sync-label">Sync Password</span>
                    <div class="mobile-profile-sync-value">
                        <span style="font-size: var(--type-caption)">••••••••</span>
                        <button onclick="copyToClipboard('{{ $profileSyncPass }}')">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endunless

        <!-- Quick Actions -->
        <div class="mobile-profile-section">
            <div class="mobile-profile-section-title">Quick Actions</div>
            <div class="mobile-profile-actions">
                <button class="mobile-profile-btn" onclick="openEditSheet()">
                    <i class="fas fa-pen-to-square"></i>
                    Edit Profile
                </button>
                <a href="{{ url('logout') }}" class="mobile-profile-btn primary">
                    <i class="fas fa-arrow-right-from-bracket"></i>
                    Logout
                </a>
            </div>
        </div>

    </div>

    @push('modals')
        <!-- Edit Profile Sheet -->
        <div class="mobile-profile-overlay" id="editProfileOverlay" onclick="closeEditSheet()"></div>
        <div class="mobile-profile-sheet" id="editProfileSheet">
            <div class="mobile-profile-sheet-handle"></div>
            <div class="mobile-profile-sheet-head">
                <h3>Edit Profile</h3>
                <button class="mobile-profile-sheet-close" onclick="closeEditSheet()">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>
            <div class="mobile-profile-sheet-body">
                <form id="editProfileForm" onsubmit="submitEditProfile(event)">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <div class="mobile-profile-field">
                        <label for="edit_fullname">Full Name</label>
                        <input type="text" id="edit_fullname" name="fullname" value="{{ $profileName }}">
                    </div>
                    <div class="mobile-profile-field">
                        <label for="edit_email">Email Address</label>
                        <input type="email" id="edit_email" name="email" value="{{ $profileEmail }}">
                    </div>
                    <div class="mobile-profile-field">
                        <label for="edit_timezone">Timezone</label>
                        <select id="edit_timezone" name="timezone">
                            <option value="UTC" {{ $profileTimezone === 'UTC' ? 'selected' : '' }}>UTC</option>
                            <option value="Asia/Jakarta" {{ $profileTimezone === 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                            <option value="Asia/Singapore" {{ $profileTimezone === 'Asia/Singapore' ? 'selected' : '' }}>Asia/Singapore</option>
                            <option value="Asia/Tokyo" {{ $profileTimezone === 'Asia/Tokyo' ? 'selected' : '' }}>Asia/Tokyo</option>
                            <option value="Europe/London" {{ $profileTimezone === 'Europe/London' ? 'selected' : '' }}>Europe/London</option>
                            <option value="America/New_York" {{ $profileTimezone === 'America/New_York' ? 'selected' : '' }}>America/New_York</option>
                        </select>
                    </div>

                    <div class="mobile-profile-divider"></div>

                    <div class="mobile-profile-section-label">
                        <i class="fas fa-lock"></i> Change Password
                    </div>

                    <div class="mobile-profile-field">
                        <label for="edit_current_password">Current Password</label>
                        <input type="password" id="edit_current_password" name="current_password" placeholder="Leave blank to keep unchanged">
                    </div>
                    <div class="mobile-profile-field">
                        <label for="edit_new_password">New Password</label>
                        <input type="password" id="edit_new_password" name="new_password" placeholder="Min 8 characters">
                    </div>
                    <div class="mobile-profile-field">
                        <label for="edit_confirm_password">Confirm New Password</label>
                        <input type="password" id="edit_confirm_password" name="new_password_confirmation" placeholder="Re-enter new password">
                    </div>

                    <div class="mobile-profile-sheet-actions">
                        <button type="button" class="mobile-profile-sheet-btn" onclick="closeEditSheet()">Cancel</button>
                        <button type="submit" class="mobile-profile-sheet-btn primary">
                            <i class="fas fa-check"></i> Save
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Toast -->
        <div class="mobile-profile-toast" id="profileToast">
            <i class="fas fa-check-circle"></i>
            <span id="profileToastText">Action completed</span>
        </div>
    @endpush

    @push('scripts')
        <script>
            let toastTimer = null;

            function showToast(message) {
                const toast = document.getElementById('profileToast');
                const toastText = document.getElementById('profileToastText');
                toastText.textContent = message;

                if (toastTimer) clearTimeout(toastTimer);

                toast.classList.add('show');
                toastTimer = setTimeout(() => {
                    toast.classList.remove('show');
                }, 2500);
            }

            function copyToClipboard(text) {
                if (!text || text === '-') {
                    showToast('Nothing to copy');
                    return;
                }

                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(() => {
                        showToast('Copied to clipboard');
                    }).catch(() => {
                        fallbackCopy(text);
                    });
                } else {
                    fallbackCopy(text);
                }
            }

            function fallbackCopy(text) {
                const textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.style.position = 'fixed';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();

                try {
                    document.execCommand('copy');
                    showToast('Copied to clipboard');
                } catch (err) {
                    showToast('Failed to copy');
                }

                document.body.removeChild(textarea);
            }

            function openEditSheet() {
                document.getElementById('editProfileOverlay').classList.add('open');
                document.getElementById('editProfileSheet').classList.add('open');
                document.body.style.overflow = 'hidden';
            }

            function closeEditSheet() {
                document.getElementById('editProfileOverlay').classList.remove('open');
                document.getElementById('editProfileSheet').classList.remove('open');
                document.body.style.overflow = '';
            }

            function submitEditProfile(e) {
                e.preventDefault();
                const form = document.getElementById('editProfileForm');
                const formData = new FormData(form);

                // Validate password fields if any are filled
                const currentPass = formData.get('current_password');
                const newPass = formData.get('new_password');
                const confirmPass = formData.get('new_password_confirmation');

                if (newPass || confirmPass || currentPass) {
                    if (!currentPass) {
                        showToast('Please enter your current password');
                        document.getElementById('edit_current_password').focus();
                        return;
                    }
                    if (newPass.length < 8) {
                        showToast('New password must be at least 8 characters');
                        document.getElementById('edit_new_password').focus();
                        return;
                    }
                    if (newPass !== confirmPass) {
                        showToast('New password and confirmation do not match');
                        document.getElementById('edit_confirm_password').focus();
                        return;
                    }
                }

                fetch('/profile-settings', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': formData.get('_token'),
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(res => {
                    if (res.ok) {
                        showToast('Profile updated successfully');
                        closeEditSheet();
                        setTimeout(() => location.reload(), 800);
                    } else {
                        showToast('Update failed. Please try again.');
                    }
                })
                .catch(() => {
                    showToast('Failed to update profile');
                });
            }
        </script>
    @endpush
@endsection
