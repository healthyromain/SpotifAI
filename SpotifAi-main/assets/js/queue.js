// assets/js/queue.js
// File d'attente globale pour toutes les pages
(function () {
  // Création du bouton d'ouverture
  const queueBtn = document.createElement("button");
  queueBtn.id = "open-queue-btn";
  queueBtn.textContent = "File d'attente";
  queueBtn.style.position = "fixed";
  queueBtn.style.bottom = "20px";
  queueBtn.style.right = "180px"; // Décalage augmenté pour éviter la barre de volume
  queueBtn.style.zIndex = 10001;
  queueBtn.style.background = "#222";
  queueBtn.style.color = "#fff";
  queueBtn.style.border = "none";
  queueBtn.style.borderRadius = "20px";
  queueBtn.style.padding = "10px 16px";
  queueBtn.style.fontSize = "15px";
  queueBtn.style.boxShadow = "0 2px 8px rgba(0,0,0,0.12)";
  queueBtn.style.cursor = "pointer";
  document.body.appendChild(queueBtn);

  // Création du menu déroulant
  const queueMenu = document.createElement("div");
  queueMenu.id = "queue-menu";
  queueMenu.style.position = "fixed";
  queueMenu.style.bottom = "56px";
  queueMenu.style.right = "180px"; // Décalage augmenté pour éviter la barre de volume
  queueMenu.style.minWidth = "220px";
  queueMenu.style.maxHeight = "220px";
  queueMenu.style.overflowY = "auto";
  queueMenu.style.background = "#222";
  queueMenu.style.color = "#fff";
  queueMenu.style.borderRadius = "10px";
  queueMenu.style.boxShadow = "0 2px 12px rgba(0,0,0,0.18)";
  queueMenu.style.display = "none";
  queueMenu.style.zIndex = 10002;
  document.body.appendChild(queueMenu);

  function updateQueueMenu() {
    if (!window.getPlayerQueue) return;
    const queue = window.getPlayerQueue();
    const current = window.getCurrentTrackIndex
      ? window.getCurrentTrackIndex()
      : 0;
    if (!queue || !queue.length) {
      queueMenu.innerHTML =
        "<div style='padding:14px;text-align:center;color:#aaa;'>File vide</div>";
      return;
    }
    queueMenu.innerHTML = queue
      .map(
        (track, i) =>
          `<div style='padding:8px 8px 8px 14px;display:flex;align-items:center;${
            i === current ? "background:#444;" : ""
          }white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer;' data-queue-index='${i}'>
        <span style='flex:1;overflow:hidden;text-overflow:ellipsis;'>${
          track.title || "Sans titre"
        }</span>
        <button data-remove-queue-index='${i}' style='background:none;border:none;color:#fff;font-size:16px;margin-left:8px;cursor:pointer;' title='Retirer'>&times;</button>
      </div>`
      )
      .join("");
    // Clic sur un titre pour le jouer
    queueMenu.querySelectorAll("[data-queue-index]").forEach((el) => {
      el.onclick = function (e) {
        if (e.target.closest("button[data-remove-queue-index]")) return;
        if (window.playTrackByIndex)
          window.playTrackByIndex(parseInt(el.dataset.queueIndex));
        updateQueueMenu();
      };
    });
    // Suppression d'un titre
    queueMenu
      .querySelectorAll("button[data-remove-queue-index]")
      .forEach((btn) => {
        btn.onclick = function (e) {
          e.stopPropagation();
          if (window.removeFromPlayerQueue)
            window.removeFromPlayerQueue(
              parseInt(btn.dataset.removeQueueIndex)
            );
          updateQueueMenu();
        };
      });
  }

  queueBtn.addEventListener("click", () => {
    queueMenu.style.display =
      queueMenu.style.display === "none" ? "block" : "none";
    updateQueueMenu();
  });

  // Ferme le menu si on clique dehors
  document.addEventListener("mousedown", (e) => {
    if (
      queueMenu.style.display === "block" &&
      !queueMenu.contains(e.target) &&
      e.target !== queueBtn
    ) {
      queueMenu.style.display = "none";
    }
  });

  // Mettre à jour la file à chaque ajout/lecture
  ["addToPlayerQueue", "setPlayerQueue", "playTrackByIndex"].forEach((fn) => {
    const orig = window[fn];
    if (typeof orig === "function") {
      window[fn] = function () {
        const res = orig.apply(this, arguments);
        updateQueueMenu();
        return res;
      };
    }
  });
})();
