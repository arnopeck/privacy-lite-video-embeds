(function () {
  'use strict';

  function buildEmbedUrl(videoId, autoplay, start, list, index) {
    var params = [
      'rel=0',
      'modestbranding=1',
      'playsinline=1'
    ];

    if (autoplay) {
      params.unshift('autoplay=1');
    }

    if (start > 0) {
      params.push('start=' + start);
    }

    if (list) {
      params.push('list=' + encodeURIComponent(list));
      if (index && /^\d+$/.test(index)) {
        params.push('index=' + index);
      }
    }

    return 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoId || 'videoseries') + '?' + params.join('&');
  }

  function loadVideo(wrapper, button) {
    var videoId = wrapper.getAttribute('data-plve-video-id');
    var list = wrapper.getAttribute('data-plve-list');
    if (list && !/^[A-Za-z0-9_-]+$/.test(list)) {
      return;
    }
    if (videoId ? !/^[A-Za-z0-9_-]{6,20}$/.test(videoId) : !list) {
      return;
    }

    var autoplay = wrapper.getAttribute('data-plve-autoplay') === '1';
    var start = parseInt(wrapper.getAttribute('data-plve-start'), 10) || 0;
    var iframe = document.createElement('iframe');

    iframe.className = 'plve-video__iframe';
    iframe.src = buildEmbedUrl(videoId, autoplay, start, list, wrapper.getAttribute('data-plve-index'));
    iframe.title = 'YouTube video player';
    iframe.loading = 'lazy';
    iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    iframe.allowFullscreen = true;

    wrapper.classList.add('plve-video--loaded');
    // Let other click listeners inspect the button before it is detached.
    window.setTimeout(function () {
      var moveFocus = document.activeElement === button;
      if (moveFocus) {
        iframe.onload = function () {
          if (document.activeElement === iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
          }
        };
      }
      wrapper.innerHTML = '';
      wrapper.appendChild(iframe);
      if (moveFocus) {
        iframe.focus({ preventScroll: true });
      }
    }, 0);
  }

  function hydrateThumbnail(wrapper) {
    if (wrapper.classList.contains('plve-video--loaded') || wrapper.hasAttribute('data-plve-thumbnail-requested')) {
      return;
    }
    var videoId = wrapper.getAttribute('data-plve-video-id');
    if (!videoId || !/^[A-Za-z0-9_-]{6,20}$/.test(videoId)) {
      return;
    }

    var existing = wrapper.querySelector('.plve-video__thumb');
    if (existing) {
      var fallback = document.createElement('span');
      fallback.className = 'plve-video__fallback';
      fallback.setAttribute('aria-hidden', 'true');
      existing.parentNode.replaceChild(fallback, existing);
      wrapper.classList.add('plve-video--no-thumb');
    }
    wrapper.setAttribute('data-plve-thumbnail-requested', '1');
    var token = wrapper.getAttribute('data-plve-thumbnail-token') || '';
    fetch(window.plveAjaxUrl + '?action=plve_thumbnail&video_id=' + encodeURIComponent(videoId) + '&token=' + encodeURIComponent(token), { credentials: 'same-origin' })
      .then(function (response) {
        return response.ok ? response.json() : null;
      })
      .then(function (payload) {
        var url = payload && payload.data && payload.data.url;
        var fallback = wrapper.querySelector('.plve-video__fallback');
        if (!url || !fallback || wrapper.classList.contains('plve-video--loaded')) {
          return;
        }

        var img = document.createElement('img');
        img.className = 'plve-video__thumb';
        img.alt = '';
        img.decoding = 'async';
        img.onload = function () {
          if (fallback.parentNode && !wrapper.classList.contains('plve-video--loaded')) {
            fallback.parentNode.replaceChild(img, fallback);
            wrapper.classList.remove('plve-video--no-thumb');
          }
        };
        img.src = existing ? url + (url.indexOf('?') === -1 ? '?' : '&') + 'plve-retry=' + Date.now() : url;
      })
      .catch(function () {});
  }

  function hydrateMissingThumbnails() {
    if (!window.plveAjaxUrl) {
      return;
    }

    var wrappers = document.querySelectorAll('.plve-video');
    for (var i = 0; i < wrappers.length; i++) {
      var wrapper = wrappers[i];
      var img = wrapper.querySelector('.plve-video__thumb');
      if (img) {
        img.addEventListener('error', hydrateThumbnail.bind(null, wrapper), { once: true });
        if (img.complete && img.naturalWidth === 0) {
          hydrateThumbnail(wrapper);
        }
      } else if (wrapper.classList.contains('plve-video--no-thumb')) {
        hydrateThumbnail(wrapper);
      }
    }
  }

  if ('loading' === document.readyState) {
    document.addEventListener('DOMContentLoaded', hydrateMissingThumbnails);
  } else {
    hydrateMissingThumbnails();
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('.plve-video__button');
    if (!button) {
      return;
    }

    var wrapper = button.closest('.plve-video');
    if (!wrapper || wrapper.classList.contains('plve-video--loaded')) {
      return;
    }

    event.preventDefault();
    loadVideo(wrapper, button);
  });
}());
