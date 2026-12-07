/* India Chalk — payment page (/pay/{token}). Razorpay Standard Checkout + PayPal JS SDK buttons. */
(function () {
  'use strict';
  var cfg = window.ICPay;
  if (!cfg) return;

  var terms = document.getElementById('pay-terms');
  var msg = document.querySelector('[data-pay-msg]');
  var rzpBtn = document.querySelector('[data-pay-razorpay]');
  var ppBox = document.querySelector('[data-pay-paypal]');

  function say(text) {
    if (!msg) return;
    msg.textContent = text || '';
    msg.hidden = !text;
    if (text) msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function track(event, params) {
    try {
      var p = Object.assign({ currency: cfg.currency, value: cfg.amount, transaction_id: cfg.reference }, params || {});
      if (window.gtag) window.gtag('event', event, p);
      if (window.dataLayer) window.dataLayer.push(Object.assign({ event: event }, p));
    } catch (e) { /* never block a payment on analytics */ }
  }

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': (window.IC && window.IC.csrf) || '' },
      body: JSON.stringify(body || {})
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) {
        if (!r.ok && r.status !== 202) {
          var err = new Error(data.message || (r.status === 419 ? 'This page has been open a while. Refresh it and try again.' : 'Something went wrong. You have not been charged. Please try again.'));
          err.data = data;
          throw err;
        }
        return data;
      });
    });
  }

  function loadScript(src) {
    return new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = src; s.async = true;
      s.onload = resolve;
      s.onerror = function () { reject(new Error('Could not load the payment window. Check your connection, turn off any ad blocker for this page, and try again.')); };
      document.head.appendChild(s);
    });
  }

  function agreed() {
    if (terms && !terms.checked) {
      say('Please tick the box to agree to the booking terms first.');
      terms.focus();
      return false;
    }
    say('');
    return true;
  }

  function setReady() {
    var ok = !terms || terms.checked;
    if (rzpBtn) rzpBtn.disabled = !ok;
    if (ppBox) ppBox.classList.toggle('is-locked', !ok);
    if (ok) say('');
  }
  if (terms) terms.addEventListener('change', setReady);
  setReady();

  /* Razorpay ------------------------------------------------------------- */
  if (rzpBtn && cfg.razorpay) {
    var label = rzpBtn.textContent;
    var busy = function (on, text) { rzpBtn.disabled = on; rzpBtn.textContent = on ? (text || 'Opening secure checkout…') : label; };

    rzpBtn.addEventListener('click', function () {
      if (!agreed()) return;
      busy(true);
      track('begin_checkout', { payment_type: 'razorpay' });

      Promise.all([
        post(cfg.razorpay.order),
        window.Razorpay ? Promise.resolve() : loadScript('https://checkout.razorpay.com/v1/checkout.js')
      ]).then(function (res) {
        var o = res[0];
        var rzp = new window.Razorpay({
          key: o.key, order_id: o.order_id, amount: o.amount, currency: o.currency,
          name: o.name, description: o.description, image: o.image, prefill: o.prefill, notes: o.notes,
          theme: { color: '#1C1B17' },
          retry: { enabled: true, max_count: 3 },
          modal: {
            confirm_close: true,
            ondismiss: function () { busy(false); say('The payment window was closed. You have not been charged.'); }
          },
          handler: function (r) {
            busy(true, 'Confirming your payment…');
            post(cfg.razorpay.verify, r).then(function (d) {
              track('purchase', { payment_type: 'razorpay' });
              window.location.href = d.redirect;
            }).catch(function (e) { busy(false); say(e.message); });
          }
        });
        rzp.on('payment.failed', function (r) {
          var d = (r && r.error && r.error.description) || 'The payment did not go through.';
          say(d + ' You can try again or choose another way to pay.');
        });
        rzp.open();
      }).catch(function (e) { busy(false); say(e.message); });
    });
  }

  /* PayPal --------------------------------------------------------------- */
  if (ppBox && cfg.paypal) {
    var sdk = 'https://www.paypal.com/sdk/js?client-id=' + encodeURIComponent(cfg.paypal.clientId) +
      '&currency=' + encodeURIComponent(cfg.currency) + '&intent=capture&components=buttons&disable-funding=paylater,venmo';

    loadScript(sdk).then(function () {
      ppBox.innerHTML = '';
      window.paypal.Buttons({
        style: { layout: 'vertical', color: 'black', shape: 'rect', label: 'pay', height: 48, tagline: false },
        onClick: function (data, actions) {
          if (!agreed()) return actions.reject();
          track('begin_checkout', { payment_type: 'paypal' });
          return actions.resolve();
        },
        createOrder: function () {
          return post(cfg.paypal.order).then(function (d) { return d.id; });
        },
        onApprove: function (data, actions) {
          ppBox.classList.add('is-busy');
          return post(cfg.paypal.capture, { order_id: data.orderID }).then(function (d) {
            track('purchase', { payment_type: 'paypal' });
            window.location.href = d.redirect;
          }).catch(function (e) {
            ppBox.classList.remove('is-busy');
            if (e.data && e.data.retry) return actions.restart();
            say(e.message);
          });
        },
        onCancel: function () { say('PayPal was closed before paying. You have not been charged.'); },
        onError: function () { say('PayPal ran into a problem. You have not been charged. Please try again or pay by card.'); }
      }).render(ppBox);
    }).catch(function (e) {
      ppBox.innerHTML = '<p class="pay__hint">' + e.message + '</p>';
    });
  }
})();
