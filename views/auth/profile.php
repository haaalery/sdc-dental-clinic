<?php
$pageTitle = 'My Profile & Avatar';
require_once __DIR__ . '/../layouts/header.php';
$roleLabel = ucwords(str_replace('_', ' ', $user['role'] ?? 'Staff'));
$avatarUrl = !empty($user['avatar_path']) ? (BASE_URL . '/' . htmlspecialchars($user['avatar_path'])) : '';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">My Profile &amp; Avatar</h2>
    <p class="text-xs text-slate-500 mt-1">Customize your profile photo and contact information for your <?= htmlspecialchars($roleLabel) ?> account.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Card: Avatar Preview & Upload -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 flex flex-col items-center text-center">
        <div class="relative mb-4">
            <?php if ($avatarUrl): ?>
                <img id="avatarPreviewImg" src="<?= $avatarUrl ?>" alt="Profile Avatar"
                     class="w-28 h-28 rounded-full object-cover border-4 border-slate-100 shadow-sm">
                <div id="avatarPreviewFallback" class="hidden w-28 h-28 rounded-full bg-slate-900 text-white flex items-center justify-center font-extrabold text-3xl border-4 border-slate-100 shadow-sm">
                    <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
                </div>
            <?php else: ?>
                <img id="avatarPreviewImg" src="" alt="Profile Avatar"
                     class="hidden w-28 h-28 rounded-full object-cover border-4 border-slate-100 shadow-sm">
                <div id="avatarPreviewFallback" class="w-28 h-28 rounded-full bg-slate-900 text-white flex items-center justify-center font-extrabold text-3xl border-4 border-slate-100 shadow-sm">
                    <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
                </div>
            <?php endif; ?>
        </div>

        <h3 class="text-base font-bold text-slate-900"><?= htmlspecialchars($user['full_name'] ?? 'User') ?></h3>
        <span class="mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 capitalize">
            <?= htmlspecialchars($roleLabel) ?>
        </span>
        <p class="text-[11px] text-slate-400 mt-2">
            <?= htmlspecialchars($user['branch_name'] ?? 'All Branches') ?>
        </p>

        <form action="<?= BASE_URL ?>/index.php?page=profile_avatar" method="POST" enctype="multipart/form-data" class="w-full mt-5 space-y-3">
            <label class="block w-full cursor-pointer">
                <span class="sr-only">Choose avatar photo</span>
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" onchange="previewProfileAvatar(this)"
                       class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
            </label>
            <p class="text-[10px] text-slate-400">JPG, PNG, or WEBP • Max 2 MB</p>

            <button type="submit"
                    class="w-full py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center justify-center space-x-1.5 cursor-pointer">
                <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                <span>Save Avatar Photo</span>
            </button>
        </form>

        <?php if ($avatarUrl): ?>
            <form action="<?= BASE_URL ?>/index.php?page=profile_avatar" method="POST" class="w-full mt-2">
                <input type="hidden" name="action" value="remove">
                <button type="submit"
                        class="w-full py-2 px-4 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-xl border border-rose-200 transition cursor-pointer">
                    Remove Photo
                </button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Right Card: Account Details -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
        <div class="flex items-center space-x-2 pb-4 border-b border-slate-100 mb-5">
            <i data-lucide="user-cog" class="w-4 h-4 text-slate-700"></i>
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Account Information</h3>
        </div>

        <form action="<?= BASE_URL ?>/index.php?page=profile_update" method="POST" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Username</label>
                    <input type="text" value="<?= htmlspecialchars($user['username'] ?? '') ?>" disabled
                           class="w-full p-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs text-slate-500 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Role</label>
                    <input type="text" value="<?= htmlspecialchars($roleLabel) ?>" disabled
                           class="w-full p-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs text-slate-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" name="full_name" required value="<?= htmlspecialchars($user['full_name'] ?? '') ?>"
                       class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-900">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Phone</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                           class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-900">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer">
                    Save Profile Details
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function previewProfileAvatar(input) {
    if (!input.files || !input.files[0]) return;
    var reader = new FileReader();
    reader.onload = function(e) {
        var img = document.getElementById('avatarPreviewImg');
        var fallback = document.getElementById('avatarPreviewFallback');
        if (img) {
            img.src = e.target.result;
            img.classList.remove('hidden');
        }
        if (fallback) {
            fallback.classList.add('hidden');
        }
    };
    reader.readAsDataURL(input.files[0]);
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
