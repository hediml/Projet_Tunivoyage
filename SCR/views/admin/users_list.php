<div class="admin-header">
    <h1>User Management</h1>
    <div class="admin-links">
        <a href="index.php?action=admin_dashboard" class="btn">Back to Dashboard</a>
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
                <th>Verified</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($managedUsers) === 0): ?>
                <tr>
                    <td colspan="7" style="text-align:center;">No regular users found.</td>
                </tr>
            <?php else: ?>
                <?php foreach($managedUsers as $managedUser): ?>
                    <?php $photoUrl = profilePhotoUrl($managedUser['PhotoProfil'] ?? ''); ?>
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
                            <span class="admin-status-chip <?= !empty($managedUser['isVerified']) ? 'is-ok' : 'is-pending' ?>">
                                <?= !empty($managedUser['isVerified']) ? 'Verified' : 'Pending' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($managedUser['created_at'] ?? '') ?></td>
                        <td>
                            <form action="index.php?action=admin_user_delete" method="POST" onsubmit="return confirm('Delete this user account and related posts, comments and messages?');">
                                <input type="hidden" name="user_id" value="<?= (int) $managedUser['id_user'] ?>">
                                <button type="submit" class="btn btn-danger">Delete User</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
