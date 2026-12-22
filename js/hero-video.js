(() => {
  const video = document.getElementById('heroVideo');
  if (!video) return;

  const scenes = [
    { video: 'video/1-sklad.mp4', poster: 'video/1-sklad.jpg' },
    { video: 'video/2-konveyer.mp4', poster: 'video/2-konveyer.jpg' },
    { video: 'video/supermarket.mp4', poster: 'video/supermarket.jpg' },
    { video: 'video/3-agro.mp4', poster: 'video/3-agro.jpg' }
  ];
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  let current = 0;

  function updatePlayback() {
    if (reducedMotion.matches) {
      video.pause();
      return;
    }
    video.play().catch(() => {});
  }

  function showScene(index) {
    if (index === current) return;

    current = index;
    const scene = scenes[current];
    video.poster = scene.poster;
    video.src = scene.video;
    updatePlayback();
  }

  video.addEventListener('ended', () => {
    if (video.dataset.useConfiguredVideo === 'true') updatePlayback();
    else showScene((current + 1) % scenes.length);
  });
  reducedMotion.addEventListener('change', updatePlayback);
  updatePlayback();
})();
