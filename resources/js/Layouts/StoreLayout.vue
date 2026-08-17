<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
const props = withDefaults(defineProps<{ homeOverlay?: boolean }>(), { homeOverlay: false });
const page = usePage<any>();
const menuOpen = ref(false);
const searchOpen = ref(false);
const searchQuery = ref('');
const searchInput = ref<HTMLInputElement | null>(null);
const expandedCategories = ref<number[]>([]);
const cartOpen = ref(Boolean(page.props.flash?.cartOpen));
const cartItems = ref<any[]>([]);
const cartSubtotal = ref(0);
const cartUpdating = ref(new Set<number>());
const cartUpdateError = ref('');
const favoriteCount = ref(0);
const ticker = ref<HTMLElement | null>(null);
const headerPinned = ref(false);
const headerViewportOffset = ref(0);
const updateHeaderPosition = () => {
  headerPinned.value = window.innerWidth <= 800
    && window.scrollY >= (ticker.value?.offsetHeight || 0);
  headerViewportOffset.value = headerPinned.value
    ? Math.max(0, window.visualViewport?.offsetTop || 0)
    : 0;
};
const updateFavoriteCount = () => {
  try {
    favoriteCount.value = JSON.parse(localStorage.getItem('lamari-favorites') || '[]').length;
  } catch {
    favoriteCount.value = 0;
  }
};
onMounted(() => {
  updateFavoriteCount();
  updateHeaderPosition();
  window.addEventListener('storage', updateFavoriteCount);
  window.addEventListener('lamari-favorites', updateFavoriteCount);
  window.addEventListener('scroll', updateHeaderPosition, { passive: true });
  window.addEventListener('resize', updateHeaderPosition);
  window.visualViewport?.addEventListener('scroll', updateHeaderPosition);
  window.visualViewport?.addEventListener('resize', updateHeaderPosition);
});
onUnmounted(() => {
  window.removeEventListener('storage', updateFavoriteCount);
  window.removeEventListener('lamari-favorites', updateFavoriteCount);
  window.removeEventListener('scroll', updateHeaderPosition);
  window.removeEventListener('resize', updateHeaderPosition);
  window.visualViewport?.removeEventListener('scroll', updateHeaderPosition);
  window.visualViewport?.removeEventListener('resize', updateHeaderPosition);
});
watch(() => page.props.flash?.cartOpen, value => { if (value) cartOpen.value = true; });
const syncCartScrollLock = () => {
  document.body.classList.toggle('cart-is-open', cartOpen.value);
  document.querySelector<HTMLMetaElement>('meta[name="theme-color"]')
    ?.setAttribute('content', cartOpen.value ? '#ffffff' : '#f5efe7');
};
watch(cartOpen, syncCartScrollLock);
const money = (amount: number) => (amount / 100).toLocaleString('uk-UA');
const cloneCartData = <T,>(value:T):T => JSON.parse(JSON.stringify(value));
const syncCartPreview = (preview:any) => {
  cartItems.value = cloneCartData(preview?.items || []);
  cartSubtotal.value = Number(preview?.subtotal || 0);
};
watch(
  () => [page.props.cartCount, page.props.cartPreview?.subtotal],
  () => syncCartPreview(page.props.cartPreview),
  { immediate: true },
);
const cartCount = computed(() => cartItems.value.reduce((sum:number, item:any) => sum + item.quantity, 0));
const cartDiscount = () => cartItems.value.reduce((sum:number, item:any) => sum + (item.discount_total || 0), 0);
const asset = (url?: string) => !url ? '' : url.startsWith('http') ? url : `/storage/${url}`;
const itemImage = (item: any) => asset(item.variant.product.media?.find((m:any) => m.type === 'image')?.url || item.variant.product.image_url);
const displaySku = (variant:any) => String(variant?.sku || '').replace(/-\d+(?:[.,]\d+)?$/u, '');
const showVariantSelector = (item:any) => !(
  item.variant.product.variants?.length === 1
  && /^Стандарт(?:н(?:ий|а|е))?$/iu.test(String(item.variant.product.variants[0]?.name || '').trim())
);
const csrfToken = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
const replaceCart = (payload:any) => {
  cartItems.value = payload.items || [];
  cartSubtotal.value = Number(payload.subtotal || 0);
};
const cartRequest = async (url:string, body:Record<string, unknown>) => {
  const response = await fetch(url, {
    method: 'PUT',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken(),
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: JSON.stringify({ ...body, _cart_preview: true }),
  });
  if (!response.ok) throw new Error(`Cart update failed: ${response.status}`);
  replaceCart(await response.json());
};
const markCartUpdating = (variantId:number, updating:boolean) => {
  const next = new Set(cartUpdating.value);
  updating ? next.add(variantId) : next.delete(variantId);
  cartUpdating.value = next;
};
const setQuantity = async (item:any, quantity:number) => {
  if (cartUpdating.value.has(item.variant.id) || quantity < 0) return;
  const variantId = item.variant.id;
  const previous = cloneCartData({ items: cartItems.value, subtotal: cartSubtotal.value });
  const ratio = item.original_total > 0 ? item.total / item.original_total : 1;
  item.quantity = quantity;
  item.original_total = item.variant.original_price_amount * quantity;
  item.total = Math.round(item.original_total * ratio);
  item.discount_total = item.original_total - item.total;
  if (quantity === 0) cartItems.value = cartItems.value.filter((entry:any) => entry !== item);
  cartSubtotal.value = cartItems.value.reduce((sum:number, entry:any) => sum + entry.total, 0);
  cartUpdateError.value = '';
  markCartUpdating(variantId, true);
  try {
    await cartRequest(`/cart/${variantId}`, { quantity });
  } catch {
    cartItems.value = previous.items;
    cartSubtotal.value = previous.subtotal;
    cartUpdateError.value = 'Не вдалося оновити кошик. Спробуйте ще раз.';
  } finally {
    markCartUpdating(variantId, false);
  }
};
const setVariant = async (item:any, variantId:number) => {
  const previousVariantId = item.variant.id;
  if (variantId === previousVariantId || cartUpdating.value.has(previousVariantId)) return;
  const replacement = item.variant.product.variants.find((variant:any) => variant.id === variantId);
  if (!replacement) return;
  const previous = cloneCartData({ items: cartItems.value, subtotal: cartSubtotal.value });
  const ratio = item.original_total > 0 ? item.total / item.original_total : 1;
  item.variant = { ...replacement, product: item.variant.product };
  item.original_total = replacement.original_price_amount * item.quantity;
  item.total = Math.round(item.original_total * ratio);
  item.discount_total = item.original_total - item.total;
  cartSubtotal.value = cartItems.value.reduce((sum:number, entry:any) => sum + entry.total, 0);
  cartUpdateError.value = '';
  markCartUpdating(previousVariantId, true);
  try {
    await cartRequest(`/cart/${previousVariantId}/variant`, { variant_id: variantId });
  } catch {
    cartItems.value = previous.items;
    cartSubtotal.value = previous.subtotal;
    cartUpdateError.value = 'Не вдалося змінити довжину. Спробуйте ще раз.';
  } finally {
    markCartUpdating(previousVariantId, false);
  }
};
const remove = (item:any) => router.delete(`/cart/${item.variant.id}`, { preserveScroll: true });
const relatedVariant = (product:any) => product.variants?.find((variant:any) => variant.is_active && variant.stock_on_hand > variant.stock_reserved);
const relatedImage = (product:any) => asset(product.media?.find((item:any) => item.type === 'image')?.url || product.image_url);
const relatedPrice = (product:any) => relatedVariant(product)?.effective_price_amount ?? relatedVariant(product)?.price_amount ?? 0;
const relatedDiscount = (product:any) => Math.min(100, Math.max(0, Number(product.cart_addon_discount_percentage || 0)));
const relatedDiscountedPrice = (product:any) => Math.round(relatedPrice(product) * (100 - relatedDiscount(product)) / 100);
const addRelated = (product:any) => {
  const variant = relatedVariant(product);
  if (variant) router.post(`/cart/${variant.id}/addon`, { source_product_id: product.cart_addon_source_product_id }, { preserveScroll: true });
};
const toggleCategory = (categoryId:number) => {
  expandedCategories.value = expandedCategories.value.includes(categoryId)
    ? expandedCategories.value.filter(id => id !== categoryId)
    : [...expandedCategories.value, categoryId];
};
const openSearch = () => {
  searchQuery.value = new URLSearchParams(window.location.search).get('q') || '';
  searchOpen.value = true;
  nextTick(() => searchInput.value?.focus());
};
const closeSearch = () => {
  searchOpen.value = false;
};
const submitSearch = () => {
  const query = searchQuery.value.trim();
  if (!query) return;
  searchOpen.value = false;
  router.get('/catalog', { q: query });
};
const handleEscape = (event: KeyboardEvent) => {
  if (event.key !== 'Escape') return;
  closeSearch();
  cartOpen.value = false;
  menuOpen.value = false;
};
onMounted(() => {
  window.addEventListener('keydown', handleEscape);
  syncCartScrollLock();
});
onUnmounted(() => {
  window.removeEventListener('keydown', handleEscape);
  document.body.classList.remove('cart-is-open');
  document.querySelector<HTMLMetaElement>('meta[name="theme-color"]')?.setAttribute('content', '#f5efe7');
});
</script>

<template>
  <div ref="ticker" class="ticker" :class="{ 'home-ticker-top': props.homeOverlay }" aria-label="Безкоштовне брендоване пакування">
    <div class="ticker-track">
      <span v-for="index in 4" :key="index">{{ page.props.homepage?.ticker_text || 'БЕЗКОШТОВНЕ БРЕНДОВАНЕ ПАКУВАННЯ' }}</span>
    </div>
  </div>
  <div v-if="headerPinned" class="site-header-placeholder" aria-hidden="true"></div>
  <header
    :class="{ 'is-pinned': headerPinned, 'home-overlay-header': props.homeOverlay && !headerPinned }"
    :style="headerPinned ? { top: `${headerViewportOffset}px` } : undefined"
  >
    <Link href="/" class="brand" aria-label="Lamari Jewelry">
      <img :src="'/images/brand/lamari-logo-hq.png?v=1'" alt="Lamari Jewelry">
    </Link>
    <nav class="desktop-primary-nav" aria-label="Основна навігація">
      <Link href="/catalog">Каталог</Link>
      <Link href="/information/about">Про бренд</Link>
      <Link href="/information/delivery">Доставка і оплата</Link>
      <Link href="/#faq">Поширені питання</Link>
      <Link href="/information/cooperation">Співпраця</Link>
    </nav>
    <nav class="header-actions">
      <a href="https://www.instagram.com/lamari_jewelry/" target="_blank" rel="noopener" aria-label="Instagram" class="header-icon">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/></svg>
      </a>
      <button type="button" aria-label="Пошук у каталозі" class="header-icon" @click="openSearch">
        <svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
      </button>
      <Link href="/favorites" :aria-label="`Вподобане: ${favoriteCount}`" class="header-icon icon-with-count">
        <svg viewBox="0 0 24 24"><path d="M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
        <small>{{ favoriteCount }}</small>
      </Link>
      <button class="cart-trigger header-icon icon-with-count" aria-label="Кошик" @click="cartOpen = true">
        <svg viewBox="0 0 24 24"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
        <small>{{ cartCount }}</small>
      </button>
      <button class="menu-trigger mobile-menu-trigger header-icon" aria-label="Відкрити меню" @click="menuOpen = !menuOpen">
        <svg viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </nav>
  </header>

  <nav class="desktop-category-nav" aria-label="Категорії товарів">
    <Link
      v-for="category in page.props.catalogMenu"
      :key="category.id"
      :href="`/categories/${category.slug}`"
      :class="{ sale: category.slug.toLowerCase() === 'sale' }"
    >{{ category.name }}</Link>
  </nav>

  <div class="search-overlay" :class="{ open: searchOpen }" @click.self="closeSearch">
    <form class="site-search" role="search" @submit.prevent="submitSearch">
      <div class="site-search-head">
        <strong>Пошук</strong>
        <button type="button" aria-label="Закрити пошук" @click="closeSearch">×</button>
      </div>
      <label for="site-search-input">Назва товару або артикул</label>
      <div class="site-search-field">
        <input
          id="site-search-input"
          ref="searchInput"
          v-model="searchQuery"
          type="search"
          placeholder="Наприклад, кольє або K402-43"
          autocomplete="off"
        >
        <button type="submit" :disabled="!searchQuery.trim()" aria-label="Знайти">
          <svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
        </button>
      </div>
    </form>
  </div>

  <div class="catalog-backdrop" :class="{ open: menuOpen }" @click="menuOpen = false"></div>
  <aside class="catalog-drawer" :class="{ open: menuOpen }" aria-label="Каталог">
    <div class="catalog-drawer-head">
      <Link href="/" class="catalog-drawer-brand" aria-label="Lamari Jewelry" @click="menuOpen = false">
        <img :src="'/images/brand/lamari-logo-hq.png?v=1'" alt="Lamari Jewelry">
      </Link>
      <button class="drawer-close" aria-label="Закрити каталог" @click="menuOpen = false">×</button>
    </div>
    <nav class="drawer-grid">
      <section v-for="category in page.props.catalogMenu" :key="category.id" :class="{ expanded: expandedCategories.includes(category.id) }">
        <div class="drawer-category-row">
          <Link
            :href="`/categories/${category.slug}`"
            class="drawer-title"
            :class="{ sale: category.slug.toLowerCase() === 'sale' }"
            @click="menuOpen = false"
          >{{ category.name }}</Link>
          <button
            v-if="category.children?.length"
            class="drawer-expand"
            :aria-expanded="expandedCategories.includes(category.id)"
            :aria-label="`${expandedCategories.includes(category.id) ? 'Закрити' : 'Відкрити'} підкатегорії ${category.name}`"
            @click="toggleCategory(category.id)"
          >⌄</button>
        </div>
        <div v-if="category.children?.length" class="drawer-children">
          <Link
            v-for="child in category.children"
            :key="child.id"
            :href="`/categories/${child.slug}`"
            @click="menuOpen = false"
          >{{ child.name }}</Link>
        </div>
      </section>
    </nav>
  </aside>

  <div class="drawer-backdrop" :class="{ open: cartOpen }" @click="cartOpen = false"></div>
  <aside class="cart-drawer" :class="{ open: cartOpen }" aria-label="Кошик" :aria-hidden="!cartOpen">
    <div class="cart-drawer-head">
      <h2>Кошик</h2>
      <button type="button" class="cart-drawer-close" aria-label="Закрити кошик і продовжити покупки" @click="cartOpen = false">
        <span>Закрити</span><b aria-hidden="true">×</b>
      </button>
    </div>
    <div v-if="!cartItems.length" class="cart-drawer-empty"><p>У кошику ще немає прикрас.</p><button @click="cartOpen=false;menuOpen=true">Перейти до каталогу</button></div>
    <template v-else>
      <div class="cart-drawer-scroll">
      <div class="cart-drawer-body">
        <article v-for="item in cartItems" :key="item.variant.id" class="drawer-item">
          <img :src="itemImage(item)" :alt="item.variant.product.name" />
          <div class="drawer-item-info" :class="{ 'no-variant-choice': !showVariantSelector(item) }"><Link :href="`/products/${item.variant.product.slug}`" @click="cartOpen=false">{{ item.variant.product.name }}</Link><small>Артикул {{ displaySku(item.variant) }}</small><label v-if="showVariantSelector(item)" class="cart-size">Довжина<select :value="item.variant.id" :disabled="cartUpdating.has(item.variant.id)" @change="setVariant(item, Number(($event.target as HTMLSelectElement).value))"><option v-for="variant in item.variant.product.variants" :key="variant.id" :value="variant.id" :disabled="!variant.is_active || variant.stock_on_hand <= variant.stock_reserved">{{ variant.name }}</option></select></label><div class="drawer-item-calculation"><span class="drawer-unit-price"><del v-if="item.discount_total">{{ money(item.original_total / item.quantity) }} ₴</del><b>{{ money(item.total / item.quantity) }} ₴</b></span><div class="qty"><button aria-label="Зменшити кількість" :disabled="cartUpdating.has(item.variant.id)" @click="setQuantity(item,item.quantity-1)">−</button><span>{{ item.quantity }}</span><button aria-label="Збільшити кількість" @click="setQuantity(item,item.quantity+1)" :disabled="cartUpdating.has(item.variant.id) || item.quantity >= item.variant.stock_on_hand-item.variant.stock_reserved">+</button></div><strong>{{ money(item.total) }} ₴</strong></div></div>
          <button class="drawer-item-remove" aria-label="Видалити товар" @click="remove(item)">×</button>
        </article>
      </div>
      </div>
      <div class="cart-drawer-sticky">
      <section v-if="page.props.cartPreview.recommendations?.length" class="cart-recommendations" aria-labelledby="cart-recommendations-title">
        <h3 id="cart-recommendations-title"><span>Доповнити образ</span><small v-if="relatedDiscount(page.props.cartPreview.recommendations[0])">−{{ relatedDiscount(page.props.cartPreview.recommendations[0]) }}% при додаванні</small></h3>
        <div class="cart-recommendations-track">
          <article v-for="product in page.props.cartPreview.recommendations" :key="product.id" class="cart-recommendation-card">
            <Link :href="`/products/${product.slug}`" @click="cartOpen=false"><img :src="relatedImage(product)" :alt="product.name"><span>{{ product.name }}</span></Link>
            <div><span class="cart-recommendation-price"><s v-if="relatedDiscount(product)">{{ money(relatedPrice(product)) }} ₴</s><b>{{ money(relatedDiscountedPrice(product)) }} ₴</b><em v-if="relatedDiscount(product)">−{{ relatedDiscount(product) }}%</em></span><button type="button" class="complete-look-add" :disabled="!relatedVariant(product)" :aria-label="`Додати ${product.name} у кошик`" @click="addRelated(product)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.3 8H6.1M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg><span aria-hidden="true">+</span></button></div>
          </article>
        </div>
      </section>
      <div class="cart-drawer-footer"><p v-if="cartUpdateError" class="cart-update-error" role="alert">{{ cartUpdateError }}</p><div v-if="cartDiscount()" class="drawer-discount"><span>Ваша знижка</span><b>− {{ money(cartDiscount()) }} ₴</b></div><div class="drawer-subtotal"><span>Разом</span><b>{{ money(cartSubtotal) }} ₴</b></div><Link href="/checkout" class="button drawer-checkout" @click="cartOpen=false">Оформити замовлення</Link></div>
      </div>
    </template>
  </aside>

  <div v-if="page.props.flash?.success" class="notice">{{ page.props.flash.success }}</div>
  <main><slot /></main>
  <footer class="site-footer">
    <div class="footer-inner">
      <section class="footer-contacts" aria-label="Контакти Lamari">
        <a class="footer-phone" href="tel:+380635463954">+38 063 546 39 54</a>
        <a class="footer-email" href="mailto:lamari.jewelry.site@gmail.com">jewelrylamari@gmail.com</a>
        <div class="footer-contact-row">
          <div class="footer-payments" aria-label="Способи оплати">
            <span class="payment-badge visa">VISA</span>
            <span class="payment-badge mastercard" aria-label="Mastercard"><i></i><i></i></span>
            <span class="payment-badge paw" aria-label="Оплата при отриманні">●</span>
          </div>
          <div class="footer-socials">
            <a href="https://www.instagram.com/lamari_jewelry/" target="_blank" rel="noopener" aria-label="Instagram">
              <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/></svg>
            </a>
            <a href="https://t.me/lamari_jewelry" target="_blank" rel="noopener" aria-label="Telegram">
              <svg viewBox="0 0 24 24"><path d="M21 4 3.8 10.6c-1.2.5-1.2 1.2-.2 1.5l4.4 1.4 1.7 5.2c.2.7.1 1 .8 1 .5 0 .8-.2 1-.4l2.4-2.3 5 3.7c.9.5 1.6.2 1.8-.9L23.8 5c.3-1.2-.5-1.8-1.5-1.4Z"/><path d="m8 13.5 10.2-6.4"/></svg>
            </a>
          </div>
        </div>
      </section>

      <div class="footer-columns">
        <nav class="footer-column" aria-label="Каталог у футері">
          <h2>Каталог</h2>
          <Link href="/categories/necklaces">Кольє</Link>
          <Link href="/categories/chokers">Чокери</Link>
          <Link href="/categories/earrings">Сережки</Link>
          <Link href="/categories/chains">Ланцюжки</Link>
          <Link href="/categories/bracelets">Браслети</Link>
          <Link href="/categories/anklets">Анклети</Link>
          <Link href="/categories/rings">Каблучки</Link>
          <Link href="/categories/sets">Комплекти</Link>
          <Link href="/categories/summer">Літня колекція</Link>
          <Link href="/catalog?q=сертифікат">Сертифікати</Link>
          <Link href="/categories/pins">Булавки</Link>
          <Link href="/catalog?q=пакування">Пакування</Link>
        </nav>
        <nav class="footer-column" aria-label="Інформація у футері">
          <h2>Інформація</h2>
          <Link href="/information/about">Про бренд</Link>
          <Link href="/information/care">Догляд за виробами</Link>
          <Link href="/information/delivery">Доставка і оплата</Link>
          <Link href="/information/returns">Повернення та обмін</Link>
          <Link href="/information/contacts">Контакти</Link>
          <Link href="/information/cooperation">Співпраця</Link>
          <Link class="footer-spaced-link" href="/information/offer">Публічна оферта</Link>
          <Link href="/information/privacy">Політика обробки даних</Link>
        </nav>
      </div>
    </div>
  </footer>
</template>
