(function () {
  'use strict';

  function buildEmbedUrl(videoId, autoplay) {
    var params = [
      'rel=0',
      'modestbranding=1',
      'playsinline=1'
    ];

    if (autoplay) {
      params.unshift('autoplay=1');
    }

    return 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoId) + '?' + params.join('&');
  }

  function loadVideo(wrapper) {
    var videoId = wrapper.getAttribute('data-plve-video-id');
    if (!videoId || !/^[A-Za-z0-9_-]{6,20}$/.test(videoId)) {
      return;
    }

    var autoplay = wrapper.getAttribute('data-plve-autoplay') === '1';
    var iframe = document.createElement('iframe');

    iframe.className = 'plve-video__iframe';
    iframe.src = buildEmbedUrl(videoId, autoplay);
    iframe.title = 'YouTube video player';
    iframe.loading = 'lazy';
    iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    iframe.allowFullscreen = true;

    wrapper.classList.add('plve-video--loaded');
    wrapper.innerHTML = '';
    wrapper.appendChild(iframe);
  }

  function hydrateThumbnail(wrapper) {
    var videoId = wrapper.getAttribute('data-plve-video-id');
    if (!videoId || !/^[A-Za-z0-9_-]{6,20}$/.test(videoId)) {
      return;
    }

    fetch(window.plveAjaxUrl + '?action=plve_thumbnail&video_id=' + encodeURIComponent(videoId), { credentials: 'same-origin' })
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
        img.src = url;
      })
      .catch(function () {});
  }

  function hydrateMissingThumbnails() {
    if (!window.plveAjaxUrl) {
      return;
    }

    var wrappers = document.querySelectorAll('.plve-video--no-thumb');
    for (var i = 0; i < wrappers.length; i++) {
      hydrateThumbnail(wrappers[i]);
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
    loadVideo(wrapper);
  });
}());
