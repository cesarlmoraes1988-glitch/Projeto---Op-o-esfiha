/* ===========================
   OPÇÃO ESFIHA — JavaScript
   =========================== */

// -------- NAVBAR SCROLL --------
const header = document.getElementById('header');
window.addEventListener('scroll', () => {
  header.classList.toggle('scrolled', window.scrollY > 30);
});

// -------- MENU HAMBURGUER (mobile) --------
const hamburger = document.getElementById('hamburger');
const nav = document.getElementById('nav');

hamburger.addEventListener('click', () => {
  nav.classList.toggle('open');
  hamburger.classList.toggle('open');
});

// Fechar nav ao clicar em link
nav.querySelectorAll('.nav__link').forEach(link => {
  link.addEventListener('click', () => {
    nav.classList.remove('open');
    hamburger.classList.remove('open');
  });
});

// -------- FILTROS DE CARDÁPIO --------
const filterBtns = document.querySelectorAll('.filter-btn');
const productCards = document.querySelectorAll('.product-card[data-category]');

filterBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    // Ativa botão
    filterBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const filter = btn.dataset.filter;

    productCards.forEach(card => {
      if (filter === 'todos' || card.dataset.category === filter) {
        card.classList.remove('hidden');
        // Animação de entrada
        card.style.animation = 'none';
        card.offsetHeight; // reflow
        card.style.animation = 'fadeInUp 0.4s ease forwards';
      } else {
        card.classList.add('hidden');
      }
    });
  });
});

// -------- CARRINHO --------
let cart = [];

function formatPrice(value) {
  return value.toFixed(2).replace('.', ',');
}

function updateCartUI() {
  const count = cart.reduce((sum, item) => sum + item.qty, 0);
  const total = cart.reduce((sum, item) => sum + item.price * item.qty, 0);

  document.getElementById('cart-count').textContent = count;
  document.getElementById('cart-total').textContent = formatPrice(total);
  document.getElementById('cart-footer-total').textContent = formatPrice(total);

  // Mostrar/esconder botão flutuante
  const fab = document.getElementById('cart-fab');
  fab.style.display = count > 0 ? 'block' : 'none';

  // Renderizar itens no modal
  const itemsEl = document.getElementById('cart-items');
  const footerEl = document.getElementById('cart-footer');

  if (cart.length === 0) {
    itemsEl.innerHTML = '<p class="cart-empty">Seu carrinho está vazio 😢</p>';
    footerEl.style.display = 'none';
    return;
  }

  footerEl.style.display = 'block';
  itemsEl.innerHTML = cart.map((item, i) => `
    <div class="cart-item">
      <span class="cart-item__name">${item.name}</span>
      <div class="cart-item__qty">
        <button onclick="changeQty(${i}, -1)">−</button>
        <span>${item.qty}</span>
        <button onclick="changeQty(${i}, 1)">+</button>
      </div>
      <span class="cart-item__price">R$ ${formatPrice(item.price * item.qty)}</span>
    </div>
  `).join('');

  // Gerar link WhatsApp
  updateWhatsAppLink(total);
}

function changeQty(index, delta) {
  cart[index].qty += delta;
  if (cart[index].qty <= 0) {
    cart.splice(index, 1);
  }
  updateCartUI();
}

function updateWhatsAppLink(total) {
  const lines = cart.map(item =>
    `• ${item.qty}x ${item.name} — R$ ${formatPrice(item.price * item.qty)}`
  );
  const msg = [
    '🥙 *Olá! Gostaria de fazer um pedido:*',
    '',
    ...lines,
    '',
    `*Total: R$ ${formatPrice(total)}*`,
    '',
    'Endereço de entrega:'
  ].join('\n');

  const encoded = encodeURIComponent(msg);
  document.getElementById('whatsapp-order').href =
    `https://wa.me/5511999999999?text=${encoded}`;
}

// Adicionar ao carrinho
document.querySelectorAll('.add-to-cart').forEach(btn => {
  btn.addEventListener('click', () => {
    const name = btn.dataset.name;
    const price = parseFloat(btn.dataset.price);

    const existing = cart.find(item => item.name === name);
    if (existing) {
      existing.qty++;
    } else {
      cart.push({ name, price, qty: 1 });
    }

    // Feedback visual no botão
    const original = btn.textContent;
    btn.textContent = '✓ Adicionado!';
    btn.style.background = '#22c55e';
    setTimeout(() => {
      btn.textContent = original;
      btn.style.background = '';
    }, 1200);

    updateCartUI();
  });
});

// Abrir/fechar modal carrinho
const cartToggle = document.getElementById('cart-toggle');
const cartClose = document.getElementById('cart-close');
const cartOverlay = document.getElementById('cart-overlay');

cartToggle.addEventListener('click', () => cartOverlay.classList.add('open'));
cartClose.addEventListener('click', () => cartOverlay.classList.remove('open'));
cartOverlay.addEventListener('click', (e) => {
  if (e.target === cartOverlay) cartOverlay.classList.remove('open');
});

// -------- ANIMAÇÃO DE ENTRADA (Intersection Observer) --------
// Simula AOS (Animate on Scroll) sem biblioteca
const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.15 });

document.querySelectorAll('[data-aos]').forEach(el => {
  el.classList.add('aos-init');
  observer.observe(el);
});

// CSS dinâmico para as animações AOS
const aosStyle = document.createElement('style');
aosStyle.textContent = `
  [data-aos] { opacity: 0; transition: opacity 0.7s ease, transform 0.7s ease; }
  [data-aos="fade-right"] { transform: translateX(-40px); }
  [data-aos="fade-left"] { transform: translateX(40px); }
  [data-aos].visible { opacity: 1; transform: translate(0); }
`;
document.head.appendChild(aosStyle);

// -------- SMOOTH SCROLL para links âncora --------
document.querySelectorAll('a[href^="#"]').forEach(link => {
  link.addEventListener('click', e => {
    const target = document.querySelector(link.getAttribute('href'));
    if (target) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});
