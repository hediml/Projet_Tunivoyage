<h1>Creer un Nouveau Post</h1>
<div class="card">
    <form action="<?= htmlspecialchars(appUrl('index.php?action=posts_create')) ?>" method="POST" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="content">Contenu du message</label>
            <textarea name="content" id="content" rows="6" placeholder="Qu'avez-vous a partager ?"></textarea>
        </div>

        <div class="form-group">
            <label for="image">Ajouter une image (optionnel)</label>
            <input type="file" name="image" id="image" accept="image/*">
        </div>

        <div class="form-group">
            <label for="sentiment">Comment vous sentez-vous ?</label>
            <select name="sentiment" id="sentiment" style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 8px;">
                <option value="neutral">Neutre</option>
                <option value="positive">Heureux</option>
                <option value="negative">Triste</option>
            </select>
        </div>

        <div style="margin-top: 1.5rem; display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary">Publier</button>
            <a href="<?= htmlspecialchars(appUrl('forum/')) ?>" class="btn" style="background:#eee;">Annuler</a>
        </div>
    </form>
</div>
