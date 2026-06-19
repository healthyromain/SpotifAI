<?php
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>
<main class="abonnement-page">
  <div class="abonnement-inner">
    <h2>Choisissez votre plan d'abonnement</h2>
    <section class="plans">
      <div class="plans-grid">

        <article class="plan-card">
          <img src="<?= $base ?>/assets/img/icon.jpg" alt="icon" class="plan-icon">
          <h2>SpotifAI FREE</h2>
          <h3>Découverte</h3>
          <p>Accès gratuit avec pubs, playlists générées par l'IA, qualité audio standard.</p>
          <div class="plan-price">FREE</div>
          <div class="plan-action">
            <button class="btn-small btn-primary">Acheter</button>
          </div>
        </article>

        <article class="plan-card">
          <img src="<?= $base ?>/assets/img/icon.jpg" alt="icon" class="plan-icon">
          <h2>SpotifAI Solo</h2>
          <h3>Individuel</h3>
          <p>Abonnement personnel sans pubs, qualité audio HD, recommandations personnalisées par IA.</p>
          <div class="plan-price">4,99 €/mois</div>
          <div class="plan-action">
            <button class="btn-small btn-primary">Acheter</button>
          </div>
        </article>

        <article class="plan-card">
          <img src="<?= $base ?>/assets/img/icon.jpg" alt="icon" class="plan-icon">
          <h2>SpotifAI Duo</h2>
          <h3>Couple</h3>
          <p>Deux comptes distincts, playlists partagées, IA qui mixe les goûts des deux utilisateurs.</p>
          <div class="plan-price">7,99 €/mois</div>
          <div class="plan-action">
            <button class="btn-small btn-primary">Acheter</button>
          </div>
        </article>

        <article class="plan-card">
          <img src="<?= $base ?>/assets/img/icon.jpg" alt="icon" class="plan-icon">
          <h2>SpotifAI Family</h2>
          <h3>Famille</h3>
          <p>Jusqu'à 6 comptes, contrôle parental, playlists familiales, IA qui adapte les contenus selon l'âge.</p>
          <div class="plan-price">11,99 €/mois</div>
          <div class="plan-action">
            <button class="btn-small btn-primary">Acheter</button>
          </div>
        </article>
      </div>
    </section>

    <section class="advantages">
      <h2>Avantages / Offres</h2>
      <div class="advantages-table">
        <div class="advantages-row advantages-head">
          <div class="adv-feature">Avantages / Offres</div>
          <div class="adv-col">Free</div>
          <div class="adv-col">Solo</div>
          <div class="adv-col">Duo</div>
          <div class="adv-col">Family</div>
        </div>

        <?php $rows = [
          ['Accès gratuit', '✓', '✕', '✕', '✕'],
          ['Publicités', '✓', '✕', '✕', '✕'],
          ['Pas de pubs', '✕', '✓', '✓', '✓'],
          ['Qualité audio HD', '✕', '✓', '✓', '✓'],
          ['Recommandations IA perso', '✕', '✓', '✓', '✓'],
          ['Playlists partagées', '✕', '✕', '✓', '✓'],
          ['Mix des goûts (IA Duo)', '✕', '✕', '✓', '✕'],
          ['Jusqu’à 6 comptes', '✕', '✕', '✕', '✓'],
          ['Contrôle parental', '✕', '✕', '✕', '✓'],
          ['Playlists familiales IA', '✕', '✕', '✕', '✓'],
        ];
        foreach ($rows as $r): ?>
          <div class="advantages-row">
            <div class="adv-feature"><?= htmlspecialchars($r[0]) ?></div>
            <div class="adv-col"><?php if ($r[1] === '✓'): ?><span class="adv-ok">✓</span><?php else: ?><span class="adv-no">✕</span><?php endif; ?></div>
            <div class="adv-col"><?php if ($r[2] === '✓'): ?><span class="adv-ok">✓</span><?php else: ?><span class="adv-no">✕</span><?php endif; ?></div>
            <div class="adv-col"><?php if ($r[3] === '✓'): ?><span class="adv-ok">✓</span><?php else: ?><span class="adv-no">✕</span><?php endif; ?></div>
            <div class="adv-col"><?php if ($r[4] === '✓'): ?><span class="adv-ok">✓</span><?php else: ?><span class="adv-no">✕</span><?php endif; ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</main>