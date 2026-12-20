(function () {
  function setup() {
    var originalOpenSpot = window.openSpot;
    if (!originalOpenSpot || originalOpenSpot._novaWrapped) {
      return;
    }

    function scrollToComments() {
      var target = document.getElementById('comments');
      if (!target) {
        return false;
      }
      try {
        target.scrollIntoView({ block: 'start', behavior: 'auto' });
      } catch (e) {
        target.scrollIntoView();
      }
      return true;
    }

    function openSpotWrapped(id, url) {
      var shouldScrollToComments = false;
      if (typeof url === 'string' && url.indexOf('#comments') !== -1) {
        shouldScrollToComments = true;
        url = url.split('#')[0];
      }

      var result = originalOpenSpot(id, url);

      if (shouldScrollToComments) {
        var tries = 0;
        // Stop when another spot is opened meanwhile (j/k)
        var seq = window.spotLoadSeq;
        var timer = setInterval(function () {
          tries += 1;
          if (window.spotLoadSeq !== seq || scrollToComments() || tries > 20) {
            clearInterval(timer);
          }
        }, 200);
      }

      return result;
    }

    openSpotWrapped._novaWrapped = true;
    window.openSpot = openSpotWrapped;
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setup);
  } else {
    setup();
  }
})();
