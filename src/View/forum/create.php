<div class="legacy-forum-shell">
    <section class="section-head legacy-section-head">
        <div>
            <span class="eyebrow">Publication</span>
            <h1>Creer un nouveau post</h1>
            <p>Diffusez votre experience dans le meme layout client que le reste de la plateforme.</p>
        </div>
        <div class="action-row">
            <a href="<?= htmlspecialchars(appUrl('forum/')) ?>" class="btn btn-secondary">Retour au forum</a>
        </div>
    </section>

    <div class="panel forum-thread-card">
        <form class="entity-form" action="<?= htmlspecialchars(appUrl('index.php?action=posts_create')) ?>" method="POST" enctype="multipart/form-data" novalidate>
            <div class="form-grid one-col">
                <div>
                    <label for="content">Contenu du message</label>
                    <textarea name="content" id="content" rows="6" placeholder="Qu avez-vous a partager ?"></textarea>
                </div>

                <div>
                    <label for="image">Ajouter une image (optionnel)</label>
                    <input type="file" name="image" id="image" accept="image/*">
                </div>

                <div>
                    <label for="sentiment">Comment vous sentez-vous ?</label>
                    <select name="sentiment" id="sentiment">
                        <option value="neutral">Neutre</option>
                        <option value="positive">Heureux</option>
                        <option value="negative">Triste</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Publier</button>
                <a href="<?= htmlspecialchars(appUrl('forum/')) ?>" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
