const picker = document.querySelector(".picker");
const language = document.querySelector("#language");
const buttons = picker.querySelectorAll("button");
const panels = document.querySelectorAll("[data-sketch]");

function showSketch() {
  const requested = location.hash.slice(1);
  const active = Array.from(panels).some(
    (panel) => panel.dataset.sketch === requested,
  )
    ? requested
    : panels[0].dataset.sketch;
  for (const panel of panels) {
    panel.hidden = panel.dataset.sketch !== active;
    panel.querySelector(".status").textContent = "";
  }
  for (const button of buttons) {
    button.setAttribute("aria-pressed", String(button.dataset.id === active));
  }
  document.querySelector("#command").textContent =
    `php bin/logo.php examples/${active}.logo > ${active}.png`;
}

for (const button of buttons) {
  button.addEventListener("click", () => {
    location.hash = button.dataset.id;
  });
}
window.addEventListener("hashchange", showSketch);
showSketch();
picker.hidden = false;
language.hidden = false;
language.addEventListener("change", () => {
  location.assign(language.value + location.hash);
});

for (const panel of panels) {
  const button = panel.querySelector(".copy");
  const code = panel.querySelector("code");
  const status = panel.querySelector(".status");
  button.hidden = false;
  button.addEventListener("click", async () => {
    if (navigator.clipboard) {
      try {
        await navigator.clipboard.writeText(code.textContent);
        status.textContent = button.dataset.success;
        return;
      } catch (error) {
        if (error.name !== "NotAllowedError") throw error;
      }
    }
    window.getSelection().selectAllChildren(code);
    status.textContent = button.dataset.error;
  });
}
