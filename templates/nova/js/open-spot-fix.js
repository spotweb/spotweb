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

      var before = window.spotLoadSeq;
      var result = originalOpenSpot(id, url);

      // Not when nothing is loading here (opened in a new window)
      if (shouldScrollToComments && window.spotLoadSeq !== before) {
        // Until the spot is there; stop when it is closed or another one is opened (j/k)
        var seq = window.spotLoadSeq;
        var timer = setInterval(function () {
          if (window.spotLoadSeq !== seq || scrollToComments()) {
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
