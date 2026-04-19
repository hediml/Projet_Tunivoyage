# Guide d'utilisation du Système de Rating

## Vue d'ensemble

Le système de rating est maintenant **entièrement basé sur un service Symfony professionnel** (`RatingService`). 

### Architecture

```
Entity/Forum/Rating.php (Doctrine Entity)
    ↓
Service/Forum/RatingService.php (Logique métier)
    ↓
Controller/Forum/RatingController.php (Routes API)
    ↓
Form/Forum/PostRatingType.php (Formulaires optionnels)
```

---

## Utilisation dans les Contrôleurs

### Injecter le service
```php
use App\Service\Forum\RatingService;

public function __construct(
    private readonly RatingService $ratingService,
) {}
```

### Soumettre une note
```php
$stats = $this->ratingService->submitRating($post, $user, 5);
// Retourne: ['average' => 4.5, 'count' => 2, 'distribution' => [...]]
```

### Récupérer les stats
```php
$stats = $this->ratingService->getRatingStats($post, $userRating = 5);
// Retourne: 
// [
//   'average' => 4.5,
//   'count' => 10,
//   'userRating' => 5,
//   'distribution' => [1 => 1, 2 => 0, 3 => 2, 4 => 3, 5 => 4]
// ]
```

### Récupérer la note de l'utilisateur
```php
$userRating = $this->ratingService->getUserRating($post, $user);
// Retourne: int|null
```

### Supprimer une note
```php
$deleted = $this->ratingService->deleteRating($post, $user);
// Retourne: bool
```

### Posts les mieux notés
```php
$topPosts = $this->ratingService->getTopRatedPosts(limit: 10, minAverage: 4.0);
// Retourne: Post[]
```

---

## Utilisation dans les Templates Twig

```twig
{# Afficher la moyenne #}
<span class="rating-average">{{ post.ratings|length > 0 ? (post.ratings|map(attribute: 'value')|reduce((carry, item) => carry + item) / post.ratings|length)|round(1) : 'N/A' }}</span>

{# Afficher les étoiles #}
{% set avg = /* calcul de la moyenne */ %}
<div class="stars">
  {% for i in 1..5 %}
    <span class="star {% if i <= avg %}filled{% endif %}">⭐</span>
  {% endfor %}
</div>

{# Afficher le formulaire #}
{{ form_start(ratingForm) }}
  {{ form_widget(ratingForm.value) }}
  <button type="submit">Noter ce post</button>
{{ form_end(ratingForm) }}
```

---

## Routes API

### Poster une note (POST)
```
POST /forum/rating/{id}
Content-Type: application/x-www-form-urlencoded

value=5

Réponse:
{
  "success": true,
  "average": 4.5,
  "count": 10,
  "userRating": 5
}
```

### Récupérer les stats (GET)
```
GET /forum/rating/stats/{id}

Réponse:
{
  "average": 4.5,
  "count": 10,
  "userRating": 5,
  "distribution": {
    "1": 1,
    "2": 0,
    "3": 2,
    "4": 3,
    "5": 4
  }
}
```

### Supprimer une note (DELETE)
```
DELETE /forum/rating/{id}

Réponse:
{
  "success": true,
  "message": "Note supprimée",
  "average": 4.5,
  "count": 9
}
```

### Posts les mieux notés (GET)
```
GET /forum/rating/top-rated?limit=10&minAverage=4.0

Réponse:
{
  "posts": [
    {
      "id": 123,
      "content": "Excellente destination...",
      "average": 4.8,
      "count": 15
    }
  ]
}
```

---

## Exemple JavaScript/AJAX

```javascript
// Soumettre une note
async function submitRating(postId, rating) {
  const response = await fetch(`/forum/rating/${postId}`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `value=${rating}`,
  });
  
  const data = await response.json();
  if (data.success) {
    console.log(`Moyenne: ${data.average}, Total: ${data.count}`);
  }
}

// Récupérer les stats
async function loadRatingStats(postId) {
  const response = await fetch(`/forum/rating/stats/${postId}`);
  const stats = await response.json();
  console.log(`Moyenne: ${stats.average}`, stats.distribution);
}
```

---

## Migration vers Bundle

Ce système a été conçu pour être **100% compatible avec Symfony 6.4+** sans dépendre de bundles externes qui pourraient être incompatibles.

Si un bundle devait être utilisé à l'avenir:
1. Le service `RatingService` encapsule toute la logique métier
2. Il est facile à refactoriser ou remplacer
3. Les entités Doctrine restent inchangées

---

## Avantages de cette approche

✅ **Zéro dépendances externes** - Pas de problèmes de compatibilité  
✅ **Logique centralisée** - Tout est dans `RatingService`  
✅ **Testable** - Service injectable et mockable  
✅ **Flexible** - API et formulaires supportés  
✅ **Documenté** - Guide complet et exemples  
✅ **Professionnel** - Architecture de "bundle interne"
