// Choose Yourself — jQuery AJAX API Client with CSRF & Base URL handling
window.CYApi = (function ($) {
  function baseUrl() {
    return (window.CY_BASE || '').replace(/\/$/, '');
  }

  function url(path) {
    return baseUrl() + '/' + String(path).replace(/^\/+/, '');
  }

  function getCsrf() {
    return $('meta[name="csrf-token"]').attr('content') || window.CY_CSRF || '';
  }

  function setCsrf(token) {
    if (!token) return;
    window.CY_CSRF = token;
    var $m = $('meta[name="csrf-token"]');
    if ($m.length) $m.attr('content', token);
  }

  function extractError(xhr) {
    try {
      var json = xhr.responseJSON || (xhr.responseText ? JSON.parse(xhr.responseText) : null);
      if (json && json.error && json.error.message) return json.error.message;
      if (json && json.message) return json.message;
    } catch (e) {}
    if (xhr.status === 0) return 'Network error — could not reach the server.';
    return 'Request failed (' + (xhr.status || 'error') + ').';
  }

  function request(method, path, data, query) {
    var fullUrl = url(path);
    if (query) {
      var qs = $.param(query);
      if (qs) fullUrl += (fullUrl.indexOf('?') === -1 ? '?' : '&') + qs;
    }

    var opts = {
      url: fullUrl,
      type: method,
      dataType: 'json',
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    };

    if (method !== 'GET' && method !== 'HEAD') {
      opts.headers['X-CSRF-Token'] = getCsrf();
      opts.contentType = 'application/json; charset=utf-8';
      opts.data = JSON.stringify(data || {});
    }

    return $.ajax(opts).then(
      function (res) {
        if (res && res.csrf) setCsrf(res.csrf);
        return res;
      },
      function (xhr) {
        var msg = extractError(xhr);
        var err = new Error(msg);
        err.status = xhr.status;
        err.response = xhr.responseJSON;
        if (xhr.status === 401 && !window.CY_PUBLIC_PAGE) {
          window.location.href = url('login.php');
        }
        return $.Deferred().reject(err).promise();
      }
    );
  }

  return {
    url: url,
    getCsrf: getCsrf,
    setCsrf: setCsrf,
    get: function (path, query) { return request('GET', path, null, query); },
    post: function (path, data, query) { return request('POST', path, data, query); },
    put: function (path, data, query) { return request('PUT', path, data, query); },
    patch: function (path, data, query) { return request('PATCH', path, data, query); },
    del: function (path, data, query) { return request('DELETE', path, data, query); }
  };
})(jQuery);
