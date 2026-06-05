-- Diagnostic rapide (optionnel)
-- SELECT id_user, username FROM users ORDER BY id_user;

-- Seed robuste: match sur email (plus fiable) + exclusion explicite d'un email
INSERT INTO posts (content, created_at, user_id, image_path, sentiment)
SELECT
    m.content,
    m.created_at,
    u.id_user,
    m.image_path,
    m.sentiment
FROM users u
JOIN (
    SELECT 'hedielmouldi04@gmail.com' AS email_key,
           'Question: Quel est le meilleur camping pour un week-end en famille vers le nord de la Tunisie ? Merci pour vos avis et retours d''experience.' AS content,
           '2026-05-10 09:30:00' AS created_at,
           'images/posts/1770415417039_Screenshot 2026-02-06 230253.png' AS image_path,
           'neutral' AS sentiment
    UNION ALL
    SELECT 'mustaphaabbes@gmail.com',
           'Conseil itineraire: Nous avons teste une route plus sure vers les zones de montagne. Je partage ici les points de passage utiles et les zones a eviter.',
           '2026-05-10 10:15:00',
           'images/posts/1770549129827_Screenshot 2026-02-08 121146.png',
           'joy'
    UNION ALL
    SELECT 'hedielmouldi05@gmail.com',
           'Meteo et securite: Vent fort prevu ce soir dans plusieurs zones de bivouac. Pensez a renforcer les tentes et verifier les alertes locales avant depart.',
           '2026-05-10 11:05:00',
           'images/posts/1771337468623_1770405652626_logo.png',
           'fear'
    UNION ALL
    SELECT 'hedielmouldi001@gmail.com',
           'Equipement recommande: Pour la randonnee longue distance, je recommande lampe frontale, batterie externe, trousse de secours et couverture thermique.',
           '2026-05-10 12:20:00',
           'uploads/posts/1778081065959_Screenshot_2026-02-06_230253.png',
           'neutral'
    UNION ALL
    SELECT 'mustaphaabbes@gmail.com',
           'Feedback communaute: L''espace forum nous aide a poser des questions, echanger des conseils et partager les retours d''experience plus facilement.',
           '2026-05-10 13:45:00',
           'images/posts/1770405652626_logo.png',
           'joy'
    UNION ALL
    SELECT 'hedielmouldi04@gmail.com',
           'Messagerie privee: Pour les echanges directs et personnalises (covoiturage, planning, securite), utilisez la messagerie entre utilisateurs.',
           '2026-05-10 14:10:00',
           'images/posts/1770415417039_Screenshot 2026-02-06 230253.png',
           'neutral'
) m
    ON LOWER(TRIM(u.email)) = LOWER(TRIM(m.email_key))
WHERE LOWER(TRIM(u.email)) <> 'hedi.tunivoyage.com@gmail.com';
