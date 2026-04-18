# Guide Complet du CRUD et Contrôle de Saisie - Forum et Messages

## 📋 Table des matières
1. [Vue d'ensemble générale](#vue-densemble-générale)
2. [Architecture et Flux](#architecture-et-flux)
3. [Cas 1: POSTS (Création, Affichage, Modification, Suppression)](#cas-1-posts)
4. [Cas 2: COMMENTS (Création, Affichage, Modification, Suppression)](#cas-2-comments)
5. [Cas 3: MESSAGES (Création, Affichage, Modification, Suppression)](#cas-3-messages)
6. [Contrôle de Saisie Détaillé](#contrôle-de-saisie-détaillé)
7. [Comparer Les Trois Entités](#comparer-les-trois-entités)

---

## Vue d'ensemble générale

### ✅ Le Principe Général (MÊME pour Posts, Comments, Messages)

Le système suit le même pattern CRUD pour **tous les éléments** :

```
AFFICHAGE → CRÉATION → MODIFICATION → SUPPRESSION
  (READ)    (CREATE)      (UPDATE)      (DELETE)
```

### Flux Global du CRUD:
```
1. ✅ AFFICHAGE (READ)
   └─ Un utilisateur accède à une page → Contrôleur fetch les données
   
2. ✅ CRÉATION (CREATE)
   └─ Formulaire POST → Validation → Service → Persist + Flush base de données
   
3. ✅ MODIFICATION (UPDATE)
   └─ Formulaire POST → Validation → Service → Update entity → Flush
   
4. ✅ SUPPRESSION (DELETE)
   └─ Demande DELETE → Vérification permissions → Service remove() → Flush
```

---

## Architecture et Flux

### Structure des couches:

```
USER (Formulaire/Click) 
  ↓
CONTRÔLEUR (ForumController / MessageController)
  ├─ Vérifie les permissions (IsGranted, canManagePost)
  ├─ Récupère le formulaire
  └─ Appelle le SERVICE
  
SERVICE (ForumService / MessagingService)
  ├─ Valide les données supplémentaires
  ├─ Gère les fichiers (upload/suppression images)
  ├─ Fait les opérations métier complexes
  └─ Appelle Repository pour persister/modifier/supprimer
  
REPOSITORY (PostRepository / CommentRepository / MessageRepository)
  └─ Query builder + findX methods
  
DOCTRINE ORM (EntityManager)
  └─ Sauvegarde/Mise à jour/Suppression en base de données
```

---

## Cas 1: POSTS

### 📍 Architecture Post:

**Fichiers impliqués:**
- Entité: [Post.php](src/Entity/Forum/Post.php)
- Contrôleur: [ForumController.php](src/Controller/Forum/ForumController.php)
- Formulaire: [PostType.php](src/Form/Forum/PostType.php)
- Service: [ForumService.php](src/Service/Forum/ForumService.php)
- Repository: [PostRepository.php](src/Repository/Forum/PostRepository.php)

---

### 1️⃣ AFFICHAGE (READ) - L'utilisateur voit les posts

#### Route & Contrôleur
```php
#[Route('/', name: 'app_forum_index', methods: ['GET'])]
#[IsGranted('ROLE_USER')]  // ✅ Sécurité: Doit être connecté
public function index(
    Request $request,
    ForumService $forumService,
    #[CurrentUser] ?User $viewer,
): Response {
    // Appelle le service pour récupérer les posts
    return $this->renderIndexPage($request, $forumService, $viewer, $this->createForm(PostType::class, new Post()));
}
```

**Ligne par ligne:**
- `#[Route('/', name: 'app_forum_index', methods: ['GET'])]` = Route GET sur `/forum/`
- `#[IsGranted('ROLE_USER')]` = **Sécurité**: Seuls les users ROLE_USER peuvent accéder
- `#[CurrentUser] ?User $viewer` = Symfony injecte l'utilisateur actuel automatiquement

#### Service - Récupère les données
```php
public function buildFeed(?User $viewer): array
{
    // 1. Récupère tous les posts
    $posts = $this->postRepository->findFeed();
    // findFeed() = Met les posts les plus récents en premier (DESC par createdAt)
    
    // 2. Pour chaque post, récupère les statistiques (réactions)
    $postIds = array_values(array_filter(array_map(static fn (Post $post): int => (int) $post->getId(), $posts)));
    $postStats = $this->reactionService->buildStatsMap(Reaction::TARGET_POST, $postIds, $viewer);
    
    // 3. Retourne un array formaté pour la vue
    return [
        'posts' => array_map(
            fn (Post $post): array => $this->mapPost($post, $postStats[(int) $post->getId()] ?? []),
            $posts
        ),
    ];
}
```

**Explication détaillée:**
1. `$this->postRepository->findFeed()` = Requête SQL pour avoir les posts triés
2. `array_map()` = Boucle sur chaque post et l'ajoute à un array
3. `mapPost()` = Convertit l'objet Post en array PHP (format pour la vue Twig)

---

### 2️⃣ CRÉATION (CREATE) - L'utilisateur crée un post

#### Route & Contrôleur
```php
#[Route('/', name: 'app_forum_create', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function create(
    Request $request,
    ForumService $forumService,
    #[CurrentUser] ?User $viewer,
): Response {
    // 1. Crée une nouvelle instance vide de Post
    $post = new Post();
    
    // 2. Crée le formulaire avec les paramètres (inclure sentiment, etc)
    $form = $this->createForm(PostType::class, $post, [
        'include_sentiment' => true,
        'sentiment_as_bar' => true,
    ]);
    
    // 3. Analyse les données POST du formulaire
    $form->handleRequest($request);
    
    // 4. Vérification: Les ADMIN ne peuvent pas publier
    if ($this->isGranted('ROLE_ADMIN')) {
        $this->addFlash('error', 'Les administrateurs ne peuvent pas publier de messages.');
        return $this->redirectToRoute('app_forum_index');
    }

    // 5. Vérifie que le formulaire est soumis ET valide
    if ($form->isSubmitted() && $form->isValid()) {
        // 6. Appelle le service pour créer le post
        $forumService->createPost($post, $viewer, $form->get('imageFile')->getData());
        
        // 7. Message de succès
        $this->addFlash('success', 'Publication ajoutee avec succes.');
        
        // 8. Redirige vers la liste des posts
        return $this->redirectToRoute('app_forum_index');
    }

    // Si les données ne sont pas valides, redisplay le formulaire avec les erreurs
    return $this->renderIndexPage($request, $forumService, $viewer, $form);
}
```

**Ligne par ligne - Sécurité et Validation:**

| Ligne | Explication |
|-------|-------------|
| `new Post()` | Crée une instance vide du Post |
| `$form->handleRequest()` | Symfony extrait les données POST et les lie au Post object |
| `$form->isSubmitted()` | Vérifie qu'on a cliqué sur le bouton "Submit" |
| `$form->isValid()` | **Contrôle de saisie**: Valide les données selon les règles du formulaire |
| `$form->get('imageFile')->getData()` | Récupère le fichier image (optionnel) |

#### Le Contrôle de Saisie au niveau du Formulaire
```php
class PostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Champ: content (contenu du post)
            ->add('content', TextareaType::class, [
                'label' => false,
                'empty_data' => '',  // ✅ Si vide, mets une string vide
                'attr' => [
                    'placeholder' => 'Quoi de neuf?',
                ],
            ])
            // Champ: image (optionnel)
            ->add('imageFile', FileType::class, [
                'label' => false,
                'mapped' => false,  // ⚠️ Ne lie pas directement à Post.imagePath
                'required' => false,  // ✅ Image optionnelle
                'constraints' => [
                    new File(
                        maxSize: '5M',  // Max 5 Mo
                        mimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                    ),
                ],
            ]);
    }
}
```

#### Contrôle de Saisie niveau Entité
```php
class Post
{
    #[ORM\Column(length: 500)]
    #[Assert\NotBlank(message: 'Le contenu ne peut pas etre vide.')]
    #[Assert\Length(
        min: 5,
        max: 500,
        minMessage: 'Le contenu doit contenir au moins 5 caracteres.',
        maxMessage: 'Le contenu ne doit pas depasser 500 caracteres.'
    )]
    private string $content = '';
}
```

**Validations:**
1. `NotBlank` = Pas de contenu vide
2. `Length(min:5, max:500)` = Entre 5 et 500 caractères

#### Service - Crée réellement le post
```php
public function createPost(Post $post, User $author, ?UploadedFile $imageFile): void
{
    // 1. Associe le post à l'utilisateur
    $post->setUser($author);
    
    // 2. Définit le sentiment par défaut
    $post->setSentiment($post->getSentiment());
    
    // 3. Si une image est fournie, l'upload et sauve le chemin
    if ($imageFile instanceof UploadedFile) {
        $post->setImagePath($this->uploadStorage->store($imageFile, 'posts'));
        // store() = Upload le fichier et retourne le chemin
    }
    
    // 4. Persiste l'objet (le marque pour sauvegarde)
    $this->entityManager->persist($post);
    
    // 5. Flush = Exécute la requête SQL INSERT en base de données
    $this->entityManager->flush();
}
```

**Exécution base de données:**
```
persist() = Dans la mémoire de Doctrine, enregistre: "Ce Post doit être créé"
flush()   = Doctrine exécute: INSERT INTO posts (content, user_id, created_at, ...) VALUES (...)
```

---

### 3️⃣ MODIFICATION (UPDATE) - L'utilisateur édite un post

#### Route & Contrôleur
```php
#[Route('/{id}/edit', name: 'app_forum_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function edit(
    Request $request,
    Post $post,  // ✅ Symfony injecte le Post par {id}
    ForumService $forumService,
    #[CurrentUser] ?User $viewer,
): Response {
    // 1. Vérification de permissions: Seul l'auteur ou admin peut modifier
    if (!$this->canManagePost($post, $viewer)) {
        $this->addFlash('error', 'Vous ne pouvez pas modifier cette publication.');
        return $this->redirectToRoute('app_forum_index');
    }
    
    // Méthode canManagePost:
    // return (int)$viewer->getId() === (int)$post->getUser()->getId() 
    //        || $this->isGranted('ROLE_ADMIN');

    // 2. Crée le formulaire avec le Post existant (pré-remplissage)
    $form = $this->createForm(PostType::class, $post, [
        'include_sentiment' => true,
        'allow_remove_image' => $post->getImagePath() !== null,  // Si une image existe
        'placeholder' => 'Modifiez votre experience...',
    ]);
    
    // 3. Analyse les données POST
    $form->handleRequest($request);
    
    // 4. Vérifie validation
    if ($form->isSubmitted() && $form->isValid()) {
        // 5. Appelle le service pour mettre à jour
        $forumService->updatePost(
            $post,
            $form->get('imageFile')->getData(),  // Nouvelle image (ou null)
            $form->has('removeImage') && (bool)$form->get('removeImage')->getData()  // Supprimer image?
        );
        
        $this->addFlash('success', 'Publication mise a jour avec succes.');
        return $this->redirect($returnTo);
    }
    
    // Si GET ou données invalides, affiche le formulaire
    return $this->render('forum/edit.html.twig', [
        'post' => $post,
        'post_form' => $form,
    ]);
}
```

#### Service - Met à jour le post
```php
public function updatePost(Post $post, ?UploadedFile $imageFile, bool $removeImage): void
{
    // 1. Si l'utilisateur veut supprimer l'image ACTUELLE
    if ($removeImage) {
        $this->uploadStorage->remove($post->getImagePath(), 'posts');  // Supprime du serveur
        $post->setImagePath(null);  // Vide la path en BD
    }
    
    // 2. Si une NOUVELLE image est uploadée
    if ($imageFile instanceof UploadedFile) {
        $previousImage = $post->getImagePath();  // Récupère l'ancienne
        $post->setImagePath($this->uploadStorage->store($imageFile, 'posts'));  // Upload la nouvelle
        $this->uploadStorage->remove($previousImage, 'posts');  // Supprime l'ancienne
    }
    
    // 3. Flush = Exécute: UPDATE posts SET content=..., sentiment=... WHERE post_id=...
    $this->entityManager->flush();
}
```

**Exécution base de données:**
```
flush() sans persist() MAIS Post était déjà attaché au Doctrine
        = Doctrine détecte: "Cet objet a des champs modifiés"
        = Exécute: UPDATE posts SET ... WHERE post_id={id}
```

---

### 4️⃣ SUPPRESSION (DELETE) - L'utilisateur supprime un post

#### Route & Contrôleur
```php
#[Route('/{id}/delete', name: 'app_forum_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function delete(
    Request $request,
    Post $post,
    ForumService $forumService,
    #[CurrentUser] ?User $viewer,
): RedirectResponse {
    // 1. Vérification: Seul l'auteur ou admin peut supprimer
    if (!$this->canManagePost($post, $viewer)) {
        $this->addFlash('error', 'Vous ne pouvez pas supprimer cette publication.');
        return $this->redirectToRoute('app_forum_index');
    }
    
    // 2. Vérification CSRF token (protection contre les attaques)
    if ($this->isCsrfTokenValid('delete_forum_post_' . $post->getId(), (string)$request->request->get('_token'))) {
        // Le token dans le formulaire doit matchover ce token
        // 3. Appelle le service pour supprimer
        $forumService->deletePost($post);
        $this->addFlash('success', 'Publication supprimee avec succes.');
    }
    
    return $this->redirectToRoute('app_forum_index');
}
```

**CSRF Token:**
- **Qu'est-ce que c'est?** Un token unique généré par Symfony pour chaque formulaire
- **Pourquoi?** Évite les attaques où quelqu'un d'autre supprimerait votre post sans permission
- **Comment ça marche?** Formulaire contient `<input type="hidden" name="_token" value="abc123">`, en supprime on vérifie que ce token est valide

#### Service - Supprime vraiment le post
```php
public function deletePost(Post $post): void
{
    // 1. Récupère tous les commentaires du post
    $comments = $this->commentRepository->findByPostOrdered($post);
    $commentIds = array_values(array_filter(
        array_map(static fn (Comment $comment): int => (int) $comment->getId(), $comments)
    ));

    // 2. Supprime les réactions associées au post ET aux commentaires
    //    (nettoyage des données en cascade)
    $this->reactionService->deleteTargets(Reaction::TARGET_POST, [(int)$post->getId()]);
    $this->reactionService->deleteTargets(Reaction::TARGET_COMMENT, $commentIds);
    
    // 3. Supprime l'image du serveur
    $this->uploadStorage->remove($post->getImagePath(), 'posts');
    
    // 4. Marque le post pour suppression
    $this->entityManager->remove($post);
    
    // 5. Exécute la suppression (DELETE FROM posts WHERE post_id={id})
    //    ET les commentaires aussi (cascade delete)
    $this->entityManager->flush();
}
```

**Exécution base de données:**
```
remove() = Dans la mémoire de Doctrine: "Supprime ceci"

flush()  = Exécute: DELETE FROM posts WHERE post_id={id}
         = Par CASCADE, supprime aussi les commentaires

Les réactions sont supprimées manuellement AVANT car elles n'ont pas de cascade
```

---

## Cas 2: COMMENTS

### 📍 Architecture Comment:

**Fichiers impliqués:**
- Entité: [Comment.php](src/Entity/Forum/Comment.php)
- Contrôleur: [ForumController.php](src/Controller/Forum/ForumController.php) (méthodes createComment, editComment, deleteComment)
- Formulaire: [CommentType.php](src/Form/Forum/CommentType.php)
- Service: [ForumService.php](src/Service/Forum/ForumService.php)

### ✅ Différences clés par rapport aux Posts:

| Post | Comment |
|------|---------|
| Standalone, crée seul | Attaché à un Post (relation ManyToOne) |
| Peut avoir une image | Pas d'image |
| Sentiment optionnel | Pas de sentiment |
| Thread simple | **CAN HAVE REPLIES** (parentComment) |

---

### 1️⃣ AFFICHAGE (READ) - Voir les commentaires

**Les commentaires sont affichés dans la vue du POST (pas d'affichage séparé)**

```php
// Dans PostRepository.php
public function findByPostOrdered(Post $post): array
{
    return $this->createQueryBuilder('c')
        ->andWhere('c.post = :post')
        ->setParameter('post', $post)
        ->leftJoin('c.user', 'u')
        ->addSelect('u')
        ->orderBy('c.createdAt', 'ASC', 'id', 'ASC')  // Chronologique
        ->getQuery()
        ->getResult();
}
```

**Structure du Comment:**
```php
class Comment
{
    #[ORM\ManyToOne(targetEntity: Post::class, inversedBy: 'comments')]
    private ?Post $post = null;  // ✅ Relation vers le Post parent
    
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    private ?self $parentComment = null;  // ✅ Relation vers un Comment parent (pour les replies)
    
    #[ORM\OneToMany(mappedBy: 'parentComment', targetEntity: self::class)]
    private Collection $children;  // Les réponses à ce commentaire
}
```

---

### 2️⃣ CRÉATION (CREATE) - Ajouter un commentaire

#### Route & Contrôleur
```php
#[Route('/{id}/comments', name: 'app_forum_comment_create', methods: ['POST'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function createComment(
    Request $request,
    Post $post,  // ✅ Le post auquel on ajoute un commentaire
    ForumService $forumService,
    #[CurrentUser] ?User $viewer,
): RedirectResponse {
    $postId = (int)$post->getId();
    
    // Redirige vers l'ancre des commentaires après ajout
    $returnTo = $this->safeReturnPath(
        (string)$request->request->get('return_to', ''),
        $this->buildCommentsAnchorUrl($postId)
    );

    // Vérification: L'utilisateur doit être connecté
    if (!$viewer instanceof User) {
        $this->addFlash('error', 'Veuillez vous connecter pour commenter.');
        return $this->redirect($returnTo);
    }

    // Crée et valide le formulaire
    $form = $this->createForm(CommentType::class);
    $form->handleRequest($request);

    // Si formulaire invalide ou non soumis
    if (!$form->isSubmitted() || !$form->isValid()) {
        $this->addFlash('error', $this->firstFormError($form, 'Impossible d ajouter le commentaire.'));
        return $this->redirect($returnTo);
    }

    // Extrait les données validées
    $data = (array)$form->getData();
    $parentCommentId = $form->get('parentCommentId')->getData();  // Null ou un ID
    
    // Appelle le service
    $result = $forumService->createComment(
        $post,
        $viewer,
        (string)($data['content'] ?? ''),
        $parentCommentId ? (int)$parentCommentId : null  // Pour les réponses
    );

    // Gère la réponse
    if (is_string($result)) {  // Si c'est un string, c'est une erreur
        $this->addFlash('error', $result);
    } else {  // Si c'est un Comment object, succès
        $this->addFlash('success', 'Commentaire ajoute avec succes.');
    }

    return $this->redirect($returnTo);
}
```

#### Service - Crée le commentaire
```php
public function createComment(
    Post $post,
    User $author,
    string $content,
    ?int $parentCommentId = null  // Null = commentaire principal, sinon = réponse
): Comment|string  // Retourne soit l'objet Comment, soit une string d'erreur
{
    // 1. Crée une instance vide
    $comment = new Comment();
    $comment
        ->setPost($post)  // Associe au post
        ->setUser($author)  // Associe à l'utilisateur
        ->setContent($content);  // Définit le contenu
    
    // 2. Validations supplémentaires (double-check)
    if ('' === $comment->getContent()) {
        return 'Le contenu ne peut pas etre vide.';  // Erreur
    }
    
    if (mb_strlen($comment->getContent()) > 1000) {
        return 'Le contenu ne doit pas depasser 1000 caracteres.';
    }
    
    // 3. Si c'est une réponse à un commentaire
    if ($parentCommentId) {
        // Récupère le parent
        $parentComment = $this->commentRepository->find($parentCommentId);
        
        // Vérifications: Le parent doit exister ET appartenir au même post
        if (!$parentComment instanceof Comment || 
            (int)$parentComment->getPost()?->getId() !== (int)$post->getId()) {
            return 'Commentaire parent invalide.';
        }
        
        // Associe le parent
        $comment->setParentComment($parentComment);
    }
    
    // 4. Persiste et flush
    $this->entityManager->persist($comment);
    $this->entityManager->flush();
    
    // 5. Retourne l'objet créé (succès)
    return $comment;
}
```

#### Contrôle de Saisie du Formulaire
```php
class CommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('content', TextareaType::class, [
                'label' => false,
                'required' => true,  // ✅ Obligatoire
                'empty_data' => '',
                'constraints' => [
                    new NotBlank(message: 'Le contenu ne peut pas etre vide.'),
                    new Length(
                        max: 1000,
                        maxMessage: 'Le contenu ne doit pas depasser 1000 caracteres.'
                    ),
                ],
            ])
            ->add('parentCommentId', HiddenType::class, [
                'mapped' => false,  // ⚠️ Ne lie pas à Comment.parentComment
                'required' => false,  // Peut être vide (commentaire principal)
            ]);
    }
}
```

---

### 3️⃣ MODIFICATION (UPDATE) - Éditer un commentaire

#### Route & Contrôleur
```php
#[Route('/comments/{id}/edit', name: 'app_forum_comment_edit', methods: ['POST'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function editComment(
    Request $request,
    Comment $comment,
    ForumService $forumService,
    #[CurrentUser] ?User $viewer,
): RedirectResponse {
    // Calcule la redirige vers l'ancre du commentaire modifié
    $postId = (int)$comment->getPost()?->getId();
    $returnTo = $this->safeReturnPath(
        (string)$request->request->get('return_to', ''),
        $this->buildCommentsAnchorUrl($postId)
    );

    // Vérification permissions: Seul l'auteur ou admin peut modifier
    $canEdit = (int)$viewer?->getId() === (int)$comment->getUser()?->getId() || $this->isGranted('ROLE_ADMIN');
    if (!$canEdit) {
        $this->addFlash('error', 'Vous ne pouvez pas modifier ce commentaire.');
        return $this->redirect($returnTo);
    }

    // Récupère et valide le formulaire (pas de parentCommentId en édition!)
    $form = $this->createForm(CommentType::class);
    $form->handleRequest($request);

    if (!$form->isSubmitted() || !$form->isValid()) {
        $this->addFlash('error', $this->firstFormError($form));
        return $this->redirect($returnTo);
    }

    // Appelle le service
    $data = (array)$form->getData();
    $result = $forumService->updateComment(
        $comment,
        (string)($data['content'] ?? '')
    );

    if (is_string($result)) {
        $this->addFlash('error', $result);
    } else {
        $this->addFlash('success', 'Commentaire modifie avec succes.');
    }

    return $this->redirect($returnTo);
}
```

#### Service - Met à jour le commentaire
```php
public function updateComment(Comment $comment, string $content): Comment|string
{
    // 1. Définit le nouveau contenu
    $comment->setContent($content);

    // 2. Validations (double-check)
    if ('' === $comment->getContent()) {
        return 'Le contenu ne peut pas etre vide.';
    }

    if (mb_strlen($comment->getContent()) > 1000) {
        return 'Le contenu ne doit pas depasser 1000 caracteres.';
    }

    // 3. Flush (UPDATE comments SET content=... WHERE id_comments=...)
    $this->entityManager->flush();

    return $comment;  // Succès
}
```

---

### 4️⃣ SUPPRESSION (DELETE) - Supprimer un commentaire

#### Route & Contrôleur
```php
#[Route('/comments/{id}/delete', name: 'app_forum_comment_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function deleteComment(
    Request $request,
    Comment $comment,
    ForumService $forumService,
    #[CurrentUser] ?User $viewer,
): RedirectResponse {
    $postId = (int)$comment->getPost()?->getId();
    $returnTo = $this->safeReturnPath(
        (string)$request->request->get('return_to', ''),
        $this->buildCommentsAnchorUrl($postId)
    );

    // Permissions: Seul l'auteur ou admin
    $canDelete = (int)$viewer?->getId() === (int)$comment->getUser()?->getId() || $this->isGranted('ROLE_ADMIN');
    
    if (!$canDelete) {
        $this->addFlash('error', 'Vous ne pouvez pas supprimer ce commentaire.');
    } elseif ($this->isCsrfTokenValid('delete_forum_comment_' . $comment->getId(), (string)$request->request->get('_token'))) {
        // CSRF token valide
        $forumService->deleteComment($comment);
        $this->addFlash('success', 'Commentaire supprime avec succes.');
    } else {
        $this->addFlash('error', 'Jeton de securite invalide.');
    }

    return $this->redirect($returnTo);
}
```

#### Service - Supprime le commentaire (CAS COMPLEXE!)
```php
public function deleteComment(Comment $comment): void
{
    // ⚠️ CAS COMPLEXE: Si on supprime un commentaire qui a des réponses
    // On doit AUSSI supprimer les réponses (thread entier)
    
    // 1. Récupère tous les commentaires du thread (parent + enfants)
    $threadIds = $this->commentRepository->findThreadIds($comment);
    if ($threadIds === []) {
        return;  // Rien à faire
    }

    // 2. Supprime les réactions du thread entier
    $this->reactionService->deleteTargets(Reaction::TARGET_COMMENT, $threadIds);

    // 3. Supprime les commentaires (du plus récent au plus ancien)
    //    Important: Supprimer les descendants AVANT les parents sinon violant la FK
    rsort($threadIds, SORT_NUMERIC);  // ID décroissant
    
    foreach ($threadIds as $commentId) {
        $threadComment = $this->commentRepository->find((int)$commentId);
        if ($threadComment instanceof Comment) {
            $this->entityManager->remove($threadComment);  // Marque pour suppression
        }
    }

    // 4. Flush (DELETE FROM comments WHERE id_comments IN (...))
    $this->entityManager->flush();
}
```

**Pourquoi ce cas complexe?**
```
Si on a ce structure:
  Comment 1 (parent)
    └─ Commentaire 2 (réponse)
       └─ Commentaire 3 (réponse à la réponse)

Et on supprime Commentaire 1, on doit AUSSI supprimer 2 et 3.
C'est pourquoi findThreadIds() cherche tout le thread.
```

---

## Cas 3: MESSAGES

### 📍 Architecture Message:

**Fichiers impliqués:**
- Entité: [Message.php](src/Entity/Messages/Message.php)
- Contrôleur: [MessageController.php](src/Controller/Messages/MessageController.php)
- Formulaire: [MessageType.php](src/Form/Messages/MessageType.php)
- Service: [MessagingService.php](src/Service/Messages/MessagingService.php)
- Repository: [MessageRepository.php](src/Repository/Messages/MessageRepository.php)

### ✅ Différences clés:

| Post/Comment | Message |
|--------------|---------|
| Affichage public pour tous | Privé entre deux utilisateurs |
| Pas de sender/receiver | **Sender et Receiver (relation vers User)** |
| Pas de fichiers | **Peut avoir des pièces jointes** |
| Pas de status read | **Has isRead flag** |
| Standard CRUD simple | **WebSocket/AJAX pour live chat** |

---

### 1️⃣ AFFICHAGE (READ) - Voir les conversations

#### Route & Contrôleur - Lister les conversations
```php
#[Route('/', name: 'app_messages_index', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function index(
    MessagingService $messagingService,
    UserRepository $userRepository,
    #[CurrentUser] ?User $viewer,
): Response {
    if (!$viewer instanceof User) {
        return $this->redirectToRoute('app_login');
    }

    return $this->render('messages/index.html.twig', [
        'conversations' => $messagingService->buildConversationList($viewer),  // Liste des conversations
        'available_users' => $userRepository->findAllExcept((int)$viewer->getId()),  // Autres users
        'current_user' => $viewer,
    ]);
}
```

#### Service - Construis la liste des conversations
```php
public function buildConversationList(User $viewer): array
{
    // Récupère les derniers messages (un par conversation)
    $rows = $this->messageRepository->findConversationSummaryRows((int)$viewer->getId());

    return array_map(function (array $row): array {
        $lastMessage = trim((string)($row['last_message'] ?? ''));
        $preview = '';
        
        // Crée un aperçu du dernier message
        if (mb_strlen($lastMessage) > 45) {
            $preview = mb_substr($lastMessage, 0, 45).'...';
        } else {
            $preview = $lastMessage;
        }

        return [
            'other_user_id' => (int)($row['other_user_id'] ?? 0),
            'other_user_name' => trim((string)($row['other_user_name'] ?? 'Utilisateur')),
            'preview' => $preview,  // Aperçu du message
            'unread_count' => (int)($row['unread_count'] ?? 0),  // Nombre non lus
        ];
    }, $rows);
}
```

#### Route & Contrôleur - Voir une conversation
```php
#[Route('/chat/{id}', name: 'app_messages_chat', methods: ['GET'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function chat(
    int $id,
    MessagingService $messagingService,
    UserRepository $userRepository,
    #[CurrentUser] ?User $viewer,
): Response {
    if (!$viewer instanceof User) {
        return $this->redirectToRoute('app_login');
    }

    $otherUser = $userRepository->find($id);
    
    // Vérifications
    if (!$otherUser instanceof User || (int)$otherUser->getId() === (int)$viewer->getId()) {
        $this->addFlash('error', 'Destinataire invalide.');
        return $this->redirectToRoute('app_messages_index');
    }

    // Récupère les messages de cette conversation
    $messages = $messagingService->buildChat($viewer, $otherUser);
    
    return $this->render('messages/chat.html.twig', [
        'messages' => $messages,
        'other_user' => $otherUser,
        'current_user' => $viewer,
        'message_form' => $this->createForm(MessageType::class),
    ]);
}
```

#### Service - Récupère la conversation
```php
public function buildChat(User $viewer, User $otherUser): array
{
    // 1. Marque les messages comme lus
    $this->messageRepository->markConversationAsRead((int)$viewer->getId(), (int)$otherUser->getId());
    
    // 2. Récupère tous les messages entre les deux users
    return $this->buildMessagePayloads(
        $this->messageRepository->findConversationRows((int)$viewer->getId(), (int)$otherUser->getId()),
        $viewer
    );
}
```

---

### 2️⃣ CRÉATION (CREATE) - Envoyer un message

#### Route & Contrôleur (via AJAX)
```php
#[Route('/chat/{id}/send', name: 'app_messages_send_ajax', methods: ['POST'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function sendAjax(
    Request $request,
    int $id,
    MessagingService $messagingService,
    UserRepository $userRepository,
    #[CurrentUser] ?User $viewer,
): Response {
    // Récupère le destinataire
    $otherUser = $userRepository->find($id);
    if (!$viewer instanceof User || !$otherUser instanceof User) {
        return $this->json(['success' => false, 'error' => 'Destinataire invalide.'], 422);
    }

    // Crée et valide le formulaire
    $form = $this->createForm(MessageType::class);
    $form->handleRequest($request);

    // Si formulaire invalide
    if (!$form->isSubmitted() || !$form->isValid()) {
        return $this->json([
            'success' => false,
            'error' => $this->firstFormError($form, 'Impossible d envoyer le message.'),
            'form_errors' => $this->allFormErrors($form),
        ], 422);
    }

    // Extraction des données
    $data = (array)$form->getData();
    try {
        // Appelle le service pour envoyer
        $result = $messagingService->sendMessage(
            $viewer,
            $otherUser,
            (string)($data['content'] ?? ''),  // Contenu
            $form->get('attachment')->getData()  // Fichier (optionnel)
        );
    } catch (\Throwable $e) {
        return $this->json([
            'success' => false,
            'error' => 'Upload impossible: '.$e->getMessage(),
        ], 422);
    }

    // Si c'est une string, c'est une erreur
    if (!$result instanceof Message) {
        return $this->json(['success' => false, 'error' => $result], 422);
    }

    // Succès: Retour JSON pour la mise à jour en temps réel
    $payloads = $messagingService->syncConversation($viewer, $otherUser, max(0, (int)$result->getId() - 1));
    return $this->json([
        'success' => true,
        'messages' => $payloads,  // Les nouveaux messages pour la vue
    ]);
}
```

#### Service - Envoie le message
```php
public function sendMessage(
    User $sender,
    User $receiver,
    ?string $content = null,
    ?UploadedFile $attachment = null,
    ?Post $sharedPost = null,
    bool $flush = true,
): Message|string {
    // 1. Validations de base
    if (!$sender->getId() || !$receiver->getId() || (int)$sender->getId() === (int)$receiver->getId()) {
        return 'Destinataire invalide.';
    }

    // 2. Nettoyage du contenu (trim + supprime les tags HTML)
    $cleanContent = trim(strip_tags((string)$content));
    
    // 3. Vérification: Message ne peut pas être COMPLÈTEMENT vide
    if ('' === $cleanContent && !$attachment instanceof UploadedFile && !$sharedPost instanceof Post) {
        return 'Le message ne peut pas etre vide.';
    }

    // 4. Vérification longueur
    if (mb_strlen($cleanContent) > 1000) {
        return 'Le message ne doit pas depasser 1000 caracteres.';
    }

    // 5. Crée une nouvelle instance Message
    $message = new Message();
    $message
        ->setSender($sender)
        ->setReceiver($receiver)
        ->setContent($cleanContent)
        ->setIsRead(false)  // Nouveau message = non lu
        ->setSharedPost($sharedPost);

    // 6. Gère l'upload du fichier
    if ($attachment instanceof UploadedFile) {
        $attachmentMimeType = trim((string)($attachment->getMimeType() ?: $attachment->getClientMimeType() ?: ''));
        $attachmentName = trim(str_replace("\0", '', (string)$attachment->getClientOriginalName()));

        // Vérification: Les messages vocaux ne sont pas autorisés
        if ($this->mediaPathResolver->isAudio($attachmentName, $attachmentMimeType)) {
            return 'Les messages vocaux ne sont plus autorises.';
        }

        // Sécurité: Limite les longueurs (evite les injections)
        if (mb_strlen($attachmentMimeType) > 190) {
            $attachmentMimeType = mb_substr($attachmentMimeType, 0, 190);
        }
        if (mb_strlen($attachmentName) > 250) {
            $attachmentName = mb_substr($attachmentName, 0, 250);
        }

        // Upload et stockage du chemin
        $message
            ->setFilePath($this->uploadStorage->store($attachment, 'messages'))
            ->setFileType($attachmentMimeType !== '' ? $attachmentMimeType : null)
            ->setFileName($attachmentName !== '' ? $attachmentName : null);
    }

    // 7. Persiste et flush
    $this->entityManager->persist($message);
    if ($flush) {
        $this->entityManager->flush();
    }

    return $message;  // Succès
}
```

#### Contrôle de Saisie du Formulaire
```php
class MessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Contenu du message
            ->add('content', TextareaType::class, [
                'label' => false,
                'required' => false,  // ✅ Peut être vide SI une pièce jointe
                'attr' => [
                    'rows' => 1,
                ],
                'constraints' => [
                    new Length(
                        max: 1000,
                        maxMessage: 'Le message ne doit pas depasser 1000 caracteres.'
                    ),
                ],
            ])
            // Pièce jointe (optionnel)
            ->add('attachment', FileType::class, [
                'label' => false,
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '12M',  // Max 12 Mo
                        mimeTypes: [
                            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                            'application/pdf',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            // ... beaucoup d'autres types
                        ],
                    ),
                ],
            ]);
    }
}
```

---

### 3️⃣ MODIFICATION (UPDATE) - Éditer un message

**⚠️ IMPORTANT: Dans ce système, les messages ne peuvent PAS être modifiés!**

Les messages sont en lecture seule après envoi. Seule la suppression est possible.

---

### 4️⃣ SUPPRESSION (DELETE) - Supprimer un message

```php
public function deleteMessage(Message $message): void
{
    // 1. Supprime les réactions
    $this->reactionService->deleteTargets(Reaction::TARGET_MESSAGE, [(int)$message->getId()]);
    
    // 2. Supprime le fichier du serveur
    $this->uploadStorage->remove($message->getFilePath(), 'messages');
    
    // 3. Marque pour suppression
    $this->entityManager->remove($message);
    
    // 4. Flush (DELETE FROM messages WHERE id_message=...)
    $this->entityManager->flush();
}
```

---

## Contrôle de Saisie Détaillé

### 🛡️ Trois niveaux de validation

```
1. FORMULAIRE (FormType)
   └─ Validations Symfony (NotBlank, Length, File)
   └─ Affichage des erreurs à l'utilisateur

2. ENTITÉ (Entity constraints)
   └─ Validations supplémentaires
   └─ Permet au service de re-valider

3. SERVICE (Logique métier)
   └─ Vérifications spécifiques au métier
   └─ Vérifications en base de données
   └─ Vérifications de permissions
```

### Exemple: Validation du contenu du Post

**Niveau 1: Entité**
```php
#[ORM\Column(length: 500)]
#[Assert\NotBlank(message: 'Le contenu ne peut pas etre vide.')]
#[Assert\Length(
    min: 5,
    max: 500,
    minMessage: 'Le contenu doit contenir au moins 5 caracteres.',
    maxMessage: 'Le contenu ne doit pas depasser 500 caracteres.'
)]
private string $content = '';
```

**Niveau 2: Formulaire**
```php
->add('content', TextareaType::class, [
    'label' => false,
    'empty_data' => '',
    'attr' => [
        'rows' => 5,
        'placeholder' => 'Quoi de neuf ?',
    ],
])
```

**Niveau 3: Service**
```php
public function createComment(Post $post, User $author, string $content, ?int $parentCommentId = null): Comment|string
{
    $comment = new Comment();
    $comment->setContent($content);

    // Double-check
    if ('' === $comment->getContent()) {
        return 'Le contenu ne peut pas etre vide.';
    }

    if (mb_strlen($comment->getContent()) > 1000) {
        return 'Le contenu ne doit pas depasser 1000 caracteres.';
    }
    
    // ...
}
```

### Types de Validation

| Type | Exemple | Où? |
|------|---------|-----|
| **NotBlank** | Champ vide | Entity, FormType |
| **Length** | Min/Max caractères | Entity, FormType, Service |
| **File** | Taille/Type de fichier | FormType |
| **Permission** | Seul l'auteur peut modifier | Contrôleur |
| **CSRF** | Jeton de sécurité | Contrôleur |
| **Relation** | Parent valide | Service |

---

## Comparer Les Trois Entités

### 📊 Tableau comparatif

| Fonctionnalité | Post | Comment | Message |
|---|---|---|---|
| **Affichage** | Page publique forum | Intégré dans post | Chat privé |
| **Créateur** | User quelconque | User quelconque | Sender (User) |
| **Destinataire** | Public | Attaché à Post | Receiver (User) |
| **Image/Fichier** | ✅ Image | ❌ Non | ✅ Fichier |
| **Sentiment** | ✅ Emotion | ❌ Non | ❌ Non |
| **Parent** | ❌ Non | ✅ Post + Comment parent | ❌ Non |
| **Répliques/Threads** | ❌ Non | ✅ Oui (replies) | ❌ Non |
| **Peut être édité** | ✅ Oui | ✅ Oui | ❌ Non |
| **Peut être supprimé** | ✅ Oui | ✅ Oui | ✅ Oui |
| **Marque comme lu** | ❌ Non | ❌ Non | ✅ isRead |
| **Réactions** | ✅ Like/Emojis | ✅ Like/Emojis | ✅ Like/Emojis |
| **Visibilité** | Public | Public (attaché) | Privé |

### 🔄 Flux CRUD Identique

```
POST         COMMENT        MESSAGE
├─ CREATE    ├─ CREATE      ├─ CREATE
├─ READ      ├─ READ        ├─ READ
├─ UPDATE    ├─ UPDATE      ├─ DELETE (pas UPDATE)
└─ DELETE    └─ DELETE      └─

Tous utilisent:
  - FormType pour validation/affichage
  - Service pour persistance
  - EntityManager pour flush
  - Repository pour récupération
```

### 🔐 Sécurité Similaire

**Pour les trois:**
1. `#[IsGranted('ROLE_USER')]` = Doit être connecté
2. Vérification des permissions: Seul l'auteur/admin peut modifier
3. CSRF tokens pour les actions sensibles
4. Contrôle de saisie à 3 niveaux

---

## Résumé Exécutif

### ✅ Points clés à retenir:

1. **Architecture en couches**: UI → Contrôleur → Service → Repository → Doctrine
2. **Même CRUD pattern**: Posts, Comments, Messages suivent la MÊME logique
3. **Validation en 3 niveaux**: Entité → Formulaire → Service
4. **Persistance Doctrine**:
   - `persist()` = Enregistre en mémoire
   - `flush()` = Éxecute la requête SQL
5. **Sécurité intégrée**: ROLE checks, Permission checks, CSRF tokens
6. **Gestion des cascades**: Supprimer un post supprime aussi ses comments
7. **Transactions**: Un flush = Tout succède ou tout échoue
8. **Nettoyage**: Strip tags, trim lespaces, limiter fichiers

### 🎯 Le pattern se résume à:

1. **READ** → `Repository->find()` → Service build + map → Twig
2. **CREATE** → Formulaire valide → Service crée → `persist()` + `flush()`
3. **UPDATE** → Formulaire valide → Service update → `flush()` (pas de persist)
4. **DELETE** → Service nettoie cascades → `remove()` + `flush()`

Tout utilise les mêmes concepts, juste avec des détails différents selon l'entité!
