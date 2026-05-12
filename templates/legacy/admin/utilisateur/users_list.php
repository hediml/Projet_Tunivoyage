<div class="admin-header">
    <h1>User Management</h1>
    <div class="admin-links">
        <a href="/admin/user/graphiques" class="btn" style="background: #0f766e; color: white; border: none;">📊 Chart.js</a>
        <a href="<?= htmlspecialchars(appUrl('admin')) ?>" class="btn">Back to Dashboard</a>
    </div>
</div>

<div class="card table-wrapper">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Photo</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Stored Password</th>
                <th>Verified</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($managedUsers) === 0): ?>
                <tr>
                    <td colspan="9" style="text-align:center;">No users found.</td>
                </tr>
            <?php else: ?>
                <?php foreach($managedUsers as $managedUser): ?>
                    <?php $photoUrl = profilePhotoUrl($managedUser['PhotoProfil'] ?? ''); ?>
                    <?php $isAdminAccount = !empty($managedUser['is_admin']); ?>
                    <?php $isCurrentAdmin = !empty($managedUser['is_current_admin']); ?>
                    <?php $storedPassword = (string) ($managedUser['password'] ?? ''); ?>
                    <?php $isStoredHash = $storedPassword !== '' && !empty(password_get_info($storedPassword)['algo']); ?>
                    <tr>
                        <td><?= (int) $managedUser['id_user'] ?></td>
                        <td>
                            <?php if($photoUrl !== ''): ?>
                                <img src="<?= htmlspecialchars($photoUrl) ?>" alt="User photo" class="admin-user-thumb">
                            <?php else: ?>
                                <span class="admin-user-thumb admin-user-thumb-fallback"><?= htmlspecialchars(strtoupper(substr((string) ($managedUser['username'] ?? 'U'), 0, 1))) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($managedUser['username'] ?? 'Unknown') ?></td>
                        <td><?= htmlspecialchars($managedUser['email'] ?? '') ?></td>
                        <td>
                            <span class="admin-status-chip <?= $isAdminAccount ? 'is-admin' : 'is-client' ?>">
                                <?= htmlspecialchars($managedUser['role_label'] ?? 'CLIENT') ?>
                            </span>
                        </td>
                        <td>
                            <?php if($isAdminAccount): ?>
                                <span class="admin-password-hidden">Hidden for admin accounts</span>
                            <?php elseif($storedPassword === ''): ?>
                                <span class="admin-password-empty">Not available</span>
                            <?php else: ?>
                                <div class="admin-password-block">
                                    <code><?= htmlspecialchars($storedPassword) ?></code>
                                    <small><?= $isStoredHash ? 'Stored hash' : 'Stored value' ?></small>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="admin-status-chip <?= !empty($managedUser['isVerified']) ? 'is-ok' : 'is-pending' ?>">
                                <?= !empty($managedUser['isVerified']) ? 'Verified' : 'Pending' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($managedUser['created_at'] ?? '') ?></td>
                        <td>
                            <?php if($isAdminAccount): ?>
                                <span class="admin-locked-note">
                                    <?= $isCurrentAdmin ? 'Your admin account is managed from Profile.' : 'Protected admin account.' ?>
                                </span>
                            <?php else: ?>
                                <form action="<?= htmlspecialchars(appUrl('index.php?action=admin_user_delete')) ?>" method="POST" onsubmit="return confirm('Delete this user account and related posts, comments and messages?');">
                                    <input type="hidden" name="user_id" value="<?= (int) $managedUser['id_user'] ?>">
                                    <button type="submit" class="btn btn-danger">Delete User</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
