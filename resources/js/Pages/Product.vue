<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { Head, useForm, Link, router, usePage } from '@inertiajs/vue3';
import StoreLayout from '../Layouts/StoreLayout.vue';
const p = defineProps<{ product: any, recommendedProducts: any[], bundleProducts: any[], productCardSetting?: any }>();
const monoInstallmentsIcon = '/images/payment/mono-installments.svg';
const privatInstallmentsIcon = '/images/payment/privat-installments.svg';
const isLetterVariant = (variant: any) => /^\p{L}$/u.test(String(variant?.name || '').trim());
const letterVariants = computed(() => p.product.variants.filter(isLetterVariant));
const requiresLetterChoice = computed(() => letterVariants.value.length > 0);
const primaryVariants = computed(() => p.product.variants.filter((variant: any) => !isLetterVariant(variant)));
const hasPrimaryVariants = computed(() => primaryVariants.value.length > 0);
const displayedPrimaryVariants = computed(() => requiresLetterChoice.value
  ? primaryVariants.value
  : p.product.variants);
const selected = ref(displayedPrimaryVariants.value[0]?.id ?? letterVariants.value[0]?.id);
const selectedLetter = ref('');
const showVariantSelector = computed(() => hasPrimaryVariants.value && !(
  displayedPrimaryVariants.value.length === 1
  && /^Стандарт(?:н(?:ий|а|е))?$/iu.test(String(displayedPrimaryVariants.value[0]?.name || '').trim())
));
const selectLetter = (variant: any) => {
  selectedLetter.value = variant.name;
  if (!hasPrimaryVariants.value) selected.value = variant.id;
};
const form = useForm({ quantity: 1, letter: '' });
const add = () => {
  if (!selected.value || (requiresLetterChoice.value && !selectedLetter.value)) return;
  form.letter = selectedLetter.value;
  form.post(`/cart/${selected.value}`, { preserveScroll: true });
};
const asset = (url?: string) => !url ? '' : url.startsWith('http') ? url : `/storage/${url}`;
const media = computed(() => p.product.media?.length ? p.product.media : [{ type: 'image', url: p.product.image_url, alt: p.product.name }]);
const carouselMedia = computed(() => media.value.length > 1
  ? [
      { ...media.value[media.value.length - 1], cloneKey: 'last-clone' },
      ...media.value.map((item: any, index: number) => ({ ...item, cloneKey: `media-${item.id || item.url}-${index}` })),
      { ...media.value[0], cloneKey: 'first-clone' },
    ]
  : media.value.map((item: any) => ({ ...item, cloneKey: `media-${item.id || item.url}` })));
const gallery = ref<HTMLElement | null>(null);
const buyButton = ref<HTMLElement | null>(null);
const showStickyBuy = ref(false);
const sizeGuideOpen = ref(false);
const tryOnOpen = ref(false);
const tryOnPhoto = ref<File | null>(null);
const tryOnPreview = ref('');
const tryOnResult = ref('');
const tryOnStatus = ref<'idle' | 'uploading' | 'processing' | 'completed' | 'failed'>('idle');
const tryOnMessage = ref('');
let tryOnPoll: ReturnType<typeof setTimeout> | undefined;
const tryOnTypes = ['necklace', 'earrings', 'bracelet', 'set_2', 'set_3'];
const tryOnEnabled = computed(() => Boolean(p.product.virtual_try_on_enabled && tryOnTypes.includes(p.product.virtual_try_on_type)));
const tryOnTitle = computed(() => ({
  necklace: 'Приміряти кольє',
  earrings: 'Приміряти сережки',
  bracelet: 'Приміряти браслет',
  set_2: 'Приміряти кольє та сережки',
  set_3: 'Приміряти кольє, сережки та браслет',
}[p.product.virtual_try_on_type] || 'Приміряти прикрасу'));
const tryOnLead = computed(() => ({
  necklace: 'Завантажте своє фото без прикрас, де добре видно шию — Lamari автоматично приміряє це кольє.',
  earrings: 'Завантажте своє фото без прикрас, де добре видно обличчя та вуха — Lamari автоматично приміряє ці сережки.',
  bracelet: 'Завантажте своє фото без прикрас, де добре видно хоча б одне зап’ястя — Lamari автоматично приміряє цей браслет.',
  set_2: 'Завантажте своє фото без прикрас, де добре видно обличчя, шию та вуха — Lamari одночасно приміряє кольє та сережки.',
  set_3: 'Завантажте своє фото без прикрас, де добре видно обличчя, шию, вуха та хоча б одне зап’ястя — Lamari одночасно приміряє всі три вироби.',
}[p.product.virtual_try_on_type] || 'Завантажте своє фото без прикрас — Lamari автоматично приміряє цей виріб.'));
const readTryOnResponse = async (response: Response) => {
  const isJson = response.headers.get('content-type')?.includes('application/json');
  if (isJson) return response.json();
  return {};
};
const resetTryOn = () => {
  clearTimeout(tryOnPoll);
  if (tryOnPreview.value) URL.revokeObjectURL(tryOnPreview.value);
  tryOnPhoto.value = null;
  tryOnPreview.value = '';
  tryOnResult.value = '';
  tryOnStatus.value = 'idle';
  tryOnMessage.value = '';
};
const selectTryOnPhoto = (event: Event) => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0] || null;
  resetTryOn();
  if (!file) return;
  if (file.size > 8 * 1024 * 1024) {
    tryOnStatus.value = 'failed';
    tryOnMessage.value = 'Фото має бути не більше 8 МБ.';
    return;
  }
  tryOnPhoto.value = file;
  tryOnPreview.value = URL.createObjectURL(file);
};
const pollTryOn = async (token: string) => {
  try {
    const response = await fetch(`/virtual-try-ons/${token}`, { headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error();
    const data = await readTryOnResponse(response);
    if (data.status === 'completed') {
      tryOnStatus.value = 'completed';
      tryOnResult.value = `${data.result_url}?v=${Date.now()}`;
      return;
    }
    if (data.status === 'failed') {
      tryOnStatus.value = 'failed';
      tryOnMessage.value = data.message || 'Не вдалося створити примірку. Спробуйте інше фото.';
      return;
    }
    tryOnStatus.value = 'processing';
    tryOnPoll = setTimeout(() => pollTryOn(token), 2500);
  } catch {
    tryOnStatus.value = 'failed';
    tryOnMessage.value = 'Не вдалося перевірити результат. Спробуйте ще раз.';
  }
};
const generateTryOn = async () => {
  if (!tryOnPhoto.value || ['uploading', 'processing'].includes(tryOnStatus.value)) return;
  tryOnStatus.value = 'uploading';
  tryOnMessage.value = '';
  const body = new FormData();
  body.append('photo', tryOnPhoto.value);
  if (selected.value) body.append('variant_id', String(selected.value));
  const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
  try {
    const response = await fetch(`/products/${p.product.slug}/virtual-try-on`, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
      body,
    });
    const data = await readTryOnResponse(response);
    if (!response.ok) {
      const message = response.status === 429
        ? 'Ви вже використали 3 примірки за останню годину. Спробуйте знову трохи пізніше.'
        : data.message || Object.values(data.errors || {})[0] || 'Не вдалося завантажити фото.';
      throw new Error(message);
    }
    tryOnStatus.value = 'processing';
    await pollTryOn(data.token);
  } catch (error: any) {
    tryOnStatus.value = 'failed';
    tryOnMessage.value = String(error?.message || 'Не вдалося запустити примірку.');
  }
};
const favorites = ref<number[]>([]);
const isFavorite = computed(() => favorites.value.includes(p.product.id));
const toggleFavorite = (productId = p.product.id) => {
  const next = favorites.value.includes(productId)
    ? favorites.value.filter(id => id !== productId)
    : [...favorites.value, productId];
  localStorage.setItem('lamari-favorites', JSON.stringify(next));
  favorites.value = next;
  window.dispatchEvent(new Event('lamari-favorites'));
};
const relatedImage = (product: any) => asset(product.media?.find((item: any) => item.type === 'image')?.url || product.image_url);
const relatedVariant = (product: any) => product.variants?.find((variant: any) => variant.is_active && variant.stock_on_hand > variant.stock_reserved);
const relatedPrice = (product: any) => relatedVariant(product)?.effective_price_amount ?? relatedVariant(product)?.price_amount ?? 0;
const addRelated = (product: any) => {
  const variant = relatedVariant(product);
  if (variant) router.post(`/cart/${variant.id}`, { quantity: 1 }, { preserveScroll: true });
};
const activeMedia = ref(0);
const zoomKey = ref<string | null>(null);
const zoomScale = ref(1);
const zoomX = ref(0);
const zoomY = ref(0);
let pinchStartDistance = 0;
let pinchStartScale = 1;
let panStartX = 0;
let panStartY = 0;
let panOriginX = 0;
let panOriginY = 0;
const touchDistance = (touches: TouchList) => Math.hypot(
  touches[0].clientX - touches[1].clientX,
  touches[0].clientY - touches[1].clientY,
);
const resetZoom = () => {
  zoomKey.value = null;
  zoomScale.value = 1;
  zoomX.value = 0;
  zoomY.value = 0;
  pinchStartDistance = 0;
};
const imageTransform = (key: string) => key === zoomKey.value
  ? { transform: `translate3d(${zoomX.value}px, ${zoomY.value}px, 0) scale(${zoomScale.value})` }
  : undefined;
const startImageGesture = (event: TouchEvent, key: string) => {
  if (event.touches.length === 2) {
    zoomKey.value = key;
    pinchStartDistance = touchDistance(event.touches);
    pinchStartScale = zoomScale.value;
  } else if (event.touches.length === 1 && zoomKey.value === key && zoomScale.value > 1) {
    panStartX = event.touches[0].clientX;
    panStartY = event.touches[0].clientY;
    panOriginX = zoomX.value;
    panOriginY = zoomY.value;
  }
};
const moveImageGesture = (event: TouchEvent, key: string) => {
  if (zoomKey.value !== key) return;

  if (event.touches.length === 2) {
    event.preventDefault();
    zoomScale.value = Math.min(4, Math.max(1, pinchStartScale * touchDistance(event.touches) / pinchStartDistance));
    if (zoomScale.value === 1) {
      zoomX.value = 0;
      zoomY.value = 0;
    }
  } else if (event.touches.length === 1 && zoomScale.value > 1) {
    event.preventDefault();
    const limitX = gallery.value?.clientWidth ? gallery.value.clientWidth * (zoomScale.value - 1) / 2 : 0;
    const limitY = gallery.value?.clientHeight ? gallery.value.clientHeight * (zoomScale.value - 1) / 2 : 0;
    zoomX.value = Math.min(limitX, Math.max(-limitX, panOriginX + event.touches[0].clientX - panStartX));
    zoomY.value = Math.min(limitY, Math.max(-limitY, panOriginY + event.touches[0].clientY - panStartY));
  }
};
const endImageGesture = (event: TouchEvent) => {
  if (event.touches.length === 0 && zoomScale.value <= 1.02) resetZoom();
  if (event.touches.length === 1 && zoomScale.value > 1) {
    panStartX = event.touches[0].clientX;
    panStartY = event.touches[0].clientY;
    panOriginX = zoomX.value;
    panOriginY = zoomY.value;
  }
};
let scrollTimer: ReturnType<typeof setTimeout> | undefined;
const scrollToPhysical = (index: number, behavior: ScrollBehavior = 'auto') => {
  const element = gallery.value;
  if (!element) return;
  element.scrollTo({ left: index * element.clientWidth, behavior });
};
const goToMedia = (index: number) => {
  resetZoom();
  const count = media.value.length;
  if (count < 2) return;
  if (index < 0) return scrollToPhysical(0, 'smooth');
  if (index >= count) return scrollToPhysical(count + 1, 'smooth');
  scrollToPhysical(index + 1, 'smooth');
};
const updateActiveMedia = () => {
  const element = gallery.value;
  if (!element || media.value.length < 2) return;
  const physicalIndex = Math.round(element.scrollLeft / element.clientWidth);
  if (physicalIndex !== activeMedia.value + 1 && zoomScale.value === 1) resetZoom();
  activeMedia.value = physicalIndex === 0
    ? media.value.length - 1
    : physicalIndex === media.value.length + 1 ? 0 : physicalIndex - 1;
  clearTimeout(scrollTimer);
  scrollTimer = setTimeout(() => {
    const settledIndex = Math.round(element.scrollLeft / element.clientWidth);
    if (settledIndex === 0) scrollToPhysical(media.value.length);
    if (settledIndex === media.value.length + 1) scrollToPhysical(1);
  }, 80);
};
const updateStickyBuy = () => {
  if (!buyButton.value) {
    showStickyBuy.value = false;
    return;
  }

  const buttonTop = buyButton.value.getBoundingClientRect().top;
  const headerBottom = document.querySelector('header')?.getBoundingClientRect().bottom ?? 0;
  showStickyBuy.value = buttonTop <= headerBottom;
};
onMounted(() => {
  try {
    favorites.value = JSON.parse(localStorage.getItem('lamari-favorites') || '[]');
  } catch {
    favorites.value = [];
  }
  nextTick(() => {
    if (media.value.length > 1) scrollToPhysical(1);
    updateStickyBuy();
  });
  window.addEventListener('scroll', updateStickyBuy, { passive: true });
  window.addEventListener('resize', updateStickyBuy);
});
onUnmounted(() => {
  window.removeEventListener('scroll', updateStickyBuy);
  window.removeEventListener('resize', updateStickyBuy);
  clearTimeout(tryOnPoll);
  if (tryOnPreview.value) URL.revokeObjectURL(tryOnPreview.value);
});
const selectedVariant = computed(() => p.product.variants.find((v: any) => v.id === selected.value));
const displaySku = (variant:any) => /^\d+\s*см$/iu.test(variant?.name || '')
  ? String(variant?.sku || '').replace(/-\d+$/u, '')
  : String(variant?.sku || '');
const productSku = computed(() => displaySku(p.product.variants[0]));
const compareAtPrice = computed(() => Number(selectedVariant.value?.discount_percentage ? selectedVariant.value.original_price_amount : p.product.compare_at_price_amount || 0));
const currentPrice = computed(() => Number(selectedVariant.value?.effective_price_amount ?? selectedVariant.value?.price_amount ?? 0));
const installmentCount = ref(4);
const installmentPrice = computed(() => Math.ceil(currentPrice.value / installmentCount.value / 100) * 100);
const bundleItems = computed(() => [p.product, ...p.bundleProducts]);
const bundleOriginalTotal = computed(() => bundleItems.value.reduce((sum: number, item: any) => {
  if (item.id === p.product.id) return sum + currentPrice.value;
  return sum + relatedPrice(item);
}, 0));
const bundleDiscount = computed(() => Math.min(100, Math.max(0, Number(p.product.bundle_discount_percentage || 0))));
const bundleTotal = computed(() => Math.round(bundleOriginalTotal.value * (100 - bundleDiscount.value) / 100));
const bundleSaving = computed(() => bundleOriginalTotal.value - bundleTotal.value);
const addBundle = () => {
  const relatedVariantIds = p.bundleProducts.map((item: any) => relatedVariant(item)?.id).filter(Boolean);
  if (selected.value && relatedVariantIds.length === p.bundleProducts.length) {
    router.post(`/cart/${selected.value}/bundle`, { related_variant_ids: relatedVariantIds }, { preserveScroll: true });
  }
};
const discountLabel = computed(() => {
  if (!compareAtPrice.value || !currentPrice.value || compareAtPrice.value <= currentPrice.value) return '';
  const catalogLabel = p.product.catalog_badges?.find((badge: any) => badge.type === 'sale')?.label;
  return catalogLabel || `-${Math.round((1 - currentPrice.value / compareAtPrice.value) * 100)}%`;
});
const defaultProductCardSetting = {
  characteristics_title: 'Характеристики',
  description_title: 'Опис товару',
  packaging_title: 'Упаковка',
  care_title: 'Догляд',
  care_text: 'Зберігайте прикраси окремо в сухому місці. Уникайте контакту з парфумами, косметикою та побутовою хімією. Після носіння протирайте виріб м’якою сухою серветкою.',
  delivery_payment_title: 'Доставка та оплата',
  delivery_text: 'Доставка по Україні здійснюється Новою поштою. Також доступна міжнародна доставка. Точний спосіб, вартість і термін доставки будуть зазначені під час оформлення замовлення.',
  payment_text: 'Замовлення можна оплатити банківською карткою, через Apple Pay або Google Pay. Також доступні передплата та оплата частинами.',
  warranty_question: 'Яка гарантія на вироби?',
  warranty_answer: 'На всі прикраси LAMARI діє гарантія 1 місяць. Якщо протягом цього часу виявиться виробничий дефект, ми безкоштовно відремонтуємо або замінимо виріб. Гарантія не поширюється на механічні пошкодження та пошкодження через недотримання рекомендацій із догляду.',
  returns_question: 'Чи можу я обміняти або повернути товар?',
  returns_answer: 'Так, ви можете обміняти товар на інший або повернути його протягом 14 днів із моменту отримання.',
  water_question: 'Чи можна мочити прикраси?',
  water_answer: 'Прикраси з ювелірної сталі можна мочити та носити не знімаючи. Прикраси з покриттям золотом або родієм рекомендуємо знімати перед душем, морем чи басейном, щоб вони якомога довше зберігали свій початковий вигляд.',
  tarnish_question: 'Чи темніють прикраси?',
  tarnish_answer: 'Наші прикраси не темніють. За умови дотримання рекомендацій із догляду та правильного зберігання вони довго зберігатимуть свій початковий вигляд.',
};
const productCardSetting = computed(() => ({ ...defaultProductCardSetting, ...(p.productCardSetting || {}) }));
const productFaqs = computed(() => [
  {
    question: productCardSetting.value.warranty_question,
    answer: productCardSetting.value.warranty_answer,
  },
  {
    question: productCardSetting.value.returns_question,
    answer: productCardSetting.value.returns_answer,
  },
  {
    question: productCardSetting.value.water_question,
    answer: productCardSetting.value.water_answer,
  },
  {
    question: productCardSetting.value.tarnish_question,
    answer: productCardSetting.value.tarnish_answer,
  },
]);
const deliveryPaymentText = computed(() => [productCardSetting.value.delivery_text, productCardSetting.value.payment_text]);
const careText = computed(() => p.product.care_text?.trim() || productCardSetting.value.care_text);
const sizeGuideKind = computed(() => {
  if (['necklace', 'bracelet', 'ring'].includes(p.product.size_guide_type)) return p.product.size_guide_type;
  const slug = p.product.category?.parent?.slug || p.product.category?.slug;
  if (['necklaces', 'chokers', 'chains'].includes(slug)) return 'necklace';
  if (['bracelets', 'anklets'].includes(slug)) return 'bracelet';
  if (slug === 'rings') return 'ring';
  return null;
});
const showSizeGuide = computed(() => Boolean(p.product.size_guide_enabled && sizeGuideKind.value));
const sizeGuideLabel = computed(() => {
  const label = p.product.size_guide_label?.trim() || '';
  return label || 'Виберіть розмір';
});
const sizeGuideContent = computed(() => ({
  necklace: {
    title: 'Як визначити розмір кольє або ланцюжка',
    text: 'Зробити це нескладно в домашніх умовах. Оберніть нитку навколо шиї та зафіксуйте її на потрібному місці. Зробіть позначку й прикладіть нитку до лінійки. Або виміряйте шию впритул сантиметровою стрічкою. До отриманого значення додайте 10 см — так ви отримаєте комфортний розмір кольє.',
    image: '/images/product/necklace-size-guide.jpg',
    alt: 'Як виміряти обхват шиї сантиметровою стрічкою',
  },
  bracelet: {
    title: 'Як визначити розмір браслета',
    text: 'Виміряйте зап’ястя впритул за виступаючою кісточкою сантиметром або звичайною ниткою. Якщо вимірювали ниткою, прикладіть її до лінійки та оберіть відповідний розмір. Необхідний запас ми додамо самі залежно від обраного виробу.',
    image: '/images/product/bracelet-size-guide.jpg',
    alt: 'Як виміряти обхват зап’ястя',
  },
  ring: {
    title: 'Як визначити розмір каблучки',
    text: 'Виміряйте внутрішній діаметр каблучки, яка вам підходить, або обгорніть палець ниткою без надмірного натягу. Виміряйте отриману довжину лінійкою та звірте її з розмірною підказкою.',
    image: '/images/product/ring-size-guide.jpg',
    alt: 'Як визначити розмір каблучки',
  },
}[sizeGuideKind.value || 'necklace']));
const siteUrl = computed(() => String((usePage().props as any).siteUrl || '').replace(/\/$/, ''));
const canonicalUrl = computed(() => `${siteUrl.value}/products/${p.product.slug}`);
const offerVariant = computed(() => p.product.variants.find((variant:any) => variant.is_active) || p.product.variants[0]);
const schema = computed(() => ({
  '@context': 'https://schema.org',
  '@type': 'Product',
  name: p.product.name,
  image: media.value.filter((m:any)=>m.type==='image').map((m:any)=>asset(m.url)),
  description: p.product.seo_description || p.product.description,
  sku: productSku.value,
  brand: { '@type': 'Brand', name: 'Lamari Jewelry' },
  offers: {
    '@type': 'Offer',
    url: canonicalUrl.value,
    priceCurrency: 'UAH',
    price: (offerVariant.value?.effective_price_amount ?? offerVariant.value?.price_amount ?? 0) / 100,
    availability: offerVariant.value?.stock_on_hand > offerVariant.value?.stock_reserved ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    itemCondition: 'https://schema.org/NewCondition',
  },
}));
</script>

<template>
  <Head>
    <title>{{ product.seo_title || product.name }}</title>
    <meta name="description" :content="product.seo_description || product.description" />
    <link rel="canonical" :href="canonicalUrl" />
    <meta property="og:type" content="product" /><meta property="og:title" :content="product.name" /><meta property="og:url" :content="canonicalUrl" />
    <component is="script" type="application/ld+json">{{ JSON.stringify(schema) }}</component>
  </Head>
  <StoreLayout>
    <div class="breadcrumbs"><Link href="/">Головна</Link> / <Link :href="`/categories/${product.category.parent?.slug || product.category.slug}`">{{ product.category.parent?.name || product.category.name }}</Link> / {{ product.name }}</div>
    <section class="product-lace">
      <div class="product-gallery">
        <span v-if="discountLabel" class="product-sale-badge">{{ discountLabel }}</span>
        <div ref="gallery" class="media-carousel" :class="{ 'is-image-zoomed': zoomScale > 1 }" @scroll.passive="updateActiveMedia">
        <figure
          v-for="item in carouselMedia"
          :key="item.cloneKey"
          :class="{ 'carousel-clone': item.cloneKey.includes('clone') }"
          @touchstart="item.type === 'image' && startImageGesture($event, item.cloneKey)"
          @touchmove="item.type === 'image' && moveImageGesture($event, item.cloneKey)"
          @touchend="item.type === 'image' && endImageGesture($event)"
          @touchcancel="resetZoom"
        >
          <img
            v-if="item.type === 'image'"
            :src="asset(item.url)"
            :alt="item.alt || product.name"
            :style="imageTransform(item.cloneKey)"
            loading="lazy"
          />
          <video
            v-else
            :src="asset(item.url)"
            :poster="asset(item.poster_url)"
            muted
            autoplay
            loop
            playsinline
            disablepictureinpicture
            disableremoteplayback
            tabindex="-1"
            preload="auto"
            @contextmenu.prevent
          >Ваш браузер не підтримує відео.</video>
        </figure>
        </div>
        <template v-if="media.length > 1">
          <button class="gallery-arrow gallery-prev" aria-label="Попереднє медіа" @click="goToMedia(activeMedia - 1)">←</button>
          <button class="gallery-arrow gallery-next" aria-label="Наступне медіа" @click="goToMedia(activeMedia + 1)">→</button>
          <div class="gallery-dots"><button v-for="(_,index) in media" :key="index" :class="{active:activeMedia===index}" :aria-label="`Медіа ${index+1}`" @click="goToMedia(index)"></button></div>
        </template>
      </div>
      <aside class="buy-panel" :class="{ 'buy-panel--single-standard': !showVariantSelector }">
        <button class="product-favorite" :class="{ active: isFavorite }" :aria-label="isFavorite ? 'Видалити з обраного' : 'Додати в обране'" @click="toggleFavorite()">
          <svg viewBox="0 0 24 24"><path d="M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
        </button>
        <h1>{{ product.name }}</h1>
        <p class="sku">Артикул {{ productSku }} · <span class="in-stock">В наявності</span></p>
        <p class="price" :class="{ 'product-sale-price': compareAtPrice }">
          <del v-if="compareAtPrice">{{ (compareAtPrice / 100).toLocaleString('uk-UA') }} ₴</del>
          <span>{{ (currentPrice / 100).toLocaleString('uk-UA') }} ₴</span>
        </p>
        <div class="installment-box">
          <span>від <b>{{ (installmentPrice / 100).toLocaleString('uk-UA') }} ₴</b> / міс</span>
          <select v-model.number="installmentCount" aria-label="Кількість платежів">
            <option :value="3">3 платежі</option>
            <option :value="4">4 платежі</option>
          </select>
          <div class="installment-banks" aria-label="Доступні банки"><img :src="monoInstallmentsIcon" alt="monobank — Покупка частинами"><img :src="privatInstallmentsIcon" alt="ПриватБанк — Оплата частинами"></div>
        </div>
        <div v-if="showSizeGuide" class="product-size-heading">
          <p class="product-size-label">{{ sizeGuideLabel }}</p>
          <button type="button" class="product-size-guide" @click="sizeGuideOpen = true">Як визначити розмір</button>
        </div>
        <span v-if="showVariantSelector" class="visually-hidden">Оберіть розмір</span>
        <div v-if="showVariantSelector" class="product-size-options">
          <div class="variant-pills variant-pills--round"><button v-for="v in displayedPrimaryVariants" :key="v.id" :class="{ active: selected === v.id }" @click="selected = v.id">{{ v.name }}</button></div>
        </div>
        <div v-if="requiresLetterChoice" class="product-letter-options">
          <p class="product-letter-label">Виберіть літеру:</p>
          <div class="variant-pills variant-pills--round"><button v-for="v in letterVariants" :key="v.id" :class="{ active: selectedLetter === v.name }" @click="selectLetter(v)">{{ v.name }}</button></div>
        </div>
        <button ref="buyButton" class="button buy" @click="add" :disabled="form.processing || !selected || (requiresLetterChoice && !selectedLetter)">Купити</button>
        <button v-if="tryOnEnabled" type="button" class="virtual-try-on-trigger" @click="tryOnOpen = true">
          <span>✦</span> {{ tryOnTitle }} на своєму фото
        </button>
        <div class="product-benefits">
          <span class="benefit-package"><b>Подарункове пакування</b><small>Безкоштовно</small></span>
          <span class="benefit-delivery"><b>Швидка доставка</b><small>Відправлення 1–2 дні</small></span>
          <span class="benefit-warranty"><b>Гарантія 1 місяць</b><small>На всі вироби</small></span>
        </div>
        <section v-if="bundleProducts.length" class="bundle-box" aria-labelledby="bundle-title">
          <div class="bundle-heading"><div><h2 id="bundle-title">Разом дешевше</h2><p>Купуй комплектом та отримай знижку</p></div><span>-{{ bundleDiscount }}%</span></div>
          <div class="bundle-content">
            <div class="bundle-products">
              <template v-for="(item, index) in bundleItems" :key="item.id">
                <article><img :src="item.id === product.id ? asset(media.find((entry:any) => entry.type === 'image')?.url || product.image_url) : relatedImage(item)" :alt="item.name"><p>{{ item.name }}</p><b>{{ ((item.id === product.id ? currentPrice : relatedPrice(item)) / 100).toLocaleString('uk-UA') }} ₴</b></article>
                <span v-if="index < bundleItems.length - 1" class="bundle-plus">+</span>
              </template>
            </div>
            <div class="bundle-summary"><div><del>{{ (bundleOriginalTotal / 100).toLocaleString('uk-UA') }} ₴</del><small>Вигода {{ (bundleSaving / 100).toLocaleString('uk-UA') }} ₴</small><strong>{{ (bundleTotal / 100).toLocaleString('uk-UA') }} ₴</strong></div><button type="button" @click="addBundle">Замовити комплект</button></div>
          </div>
        </section>
        <section v-if="recommendedProducts.length" class="complete-look" aria-labelledby="complete-look-title">
          <h2 id="complete-look-title">Доповнити образ</h2>
          <div class="complete-look-grid">
            <article v-for="item in recommendedProducts" :key="item.id" class="complete-look-card">
              <div class="complete-look-image">
                <Link :href="`/products/${item.slug}`"><img :src="relatedImage(item)" :alt="item.name" loading="lazy"></Link>
                <button type="button" :class="{ active: favorites.includes(item.id) }" :aria-label="favorites.includes(item.id) ? 'Видалити з обраного' : 'Додати в обране'" @click="toggleFavorite(item.id)">
                  <svg viewBox="0 0 24 24"><path d="M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                </button>
              </div>
              <Link :href="`/products/${item.slug}`" class="complete-look-name">{{ item.name }}</Link>
              <div class="complete-look-meta">
                <p>{{ (relatedPrice(item) / 100).toLocaleString('uk-UA') }} ₴</p>
                <button type="button" class="complete-look-add" :disabled="!relatedVariant(item)" aria-label="Додати в кошик" @click="addRelated(item)">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.3 8H6.1M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>
                  <span aria-hidden="true">+</span>
                </button>
              </div>
            </article>
          </div>
        </section>
        <details open><summary>{{ productCardSetting.characteristics_title }}</summary><dl><template v-for="(value,key) in product.characteristics"><dt>{{ key }}</dt><dd>{{ value }}</dd></template><dt>Матеріал</dt><dd>{{ product.material }}</dd></dl></details>
        <details><summary>{{ productCardSetting.description_title }}</summary><p>{{ product.description }}</p></details>
        <details><summary>{{ productCardSetting.packaging_title }}</summary><p>{{ product.packaging_text }}</p><img class="packaging-image" :src="'/images/product/lamari-packaging.webp'" alt="Подарункова брендована упаковка Lamari" loading="lazy"></details>
        <details><summary>{{ productCardSetting.care_title }}</summary><p>{{ careText }}</p></details>
        <details><summary>{{ productCardSetting.delivery_payment_title }}</summary><p v-for="paragraph in deliveryPaymentText" :key="paragraph">{{ paragraph }}</p></details>
        <details v-for="faq in productFaqs" :key="faq.question" class="product-faq"><summary>{{ faq.question }}</summary><p>{{ faq.answer }}</p></details>
      </aside>
    </section>
    <div v-if="showStickyBuy" class="sticky-buy-bar">
      <strong class="sticky-product-price">
        <del v-if="compareAtPrice">{{ (compareAtPrice / 100).toLocaleString('uk-UA') }} ₴</del>
        <span>{{ (currentPrice / 100).toLocaleString('uk-UA') }} ₴</span>
      </strong>
      <button class="button" @click="add" :disabled="form.processing || !selected">Додати в кошик</button>
    </div>
    <Teleport to="body">
      <div v-if="tryOnOpen" class="virtual-try-on-overlay" role="presentation" @click.self="tryOnOpen = false" @keydown.esc="tryOnOpen = false">
        <section class="virtual-try-on-modal" role="dialog" aria-modal="true" aria-labelledby="virtual-try-on-title">
          <button type="button" class="virtual-try-on-close" aria-label="Закрити" @click="tryOnOpen = false">×</button>
          <h2 id="virtual-try-on-title">{{ tryOnTitle }}</h2>
          <p class="virtual-try-on-lead">{{ tryOnLead }}</p>
          <label v-if="!tryOnPreview" class="virtual-try-on-upload">
            <input type="file" accept="image/jpeg,image/png,image/webp" @change="selectTryOnPhoto">
            <strong>Завантажити фото</strong>
            <span>JPG, PNG або WebP, до 8 МБ</span>
          </label>
          <div v-else class="virtual-try-on-compare">
            <figure><img :src="tryOnPreview" alt="Ваше фото до примірки"><figcaption>Ваше фото</figcaption></figure>
            <figure v-if="tryOnResult"><img :src="tryOnResult" :alt="`${product.name} на вашому фото`"><figcaption>Результат примірки</figcaption></figure>
            <div v-else class="virtual-try-on-result-placeholder" :class="{ processing: ['uploading', 'processing'].includes(tryOnStatus) }">
              <span v-if="['uploading', 'processing'].includes(tryOnStatus)" class="virtual-try-on-spinner"></span>
              <p>{{ tryOnStatus === 'uploading' ? 'Завантажуємо фото…' : tryOnStatus === 'processing' ? 'Приміряємо прикрасу…' : 'Тут з’явиться результат' }}</p>
            </div>
          </div>
          <p v-if="tryOnMessage" class="virtual-try-on-error">{{ tryOnMessage }}</p>
          <div v-if="tryOnPreview" class="virtual-try-on-actions">
            <label class="virtual-try-on-change"><input type="file" accept="image/jpeg,image/png,image/webp" @change="selectTryOnPhoto">Інше фото</label>
            <button v-if="!tryOnResult" type="button" class="button" :disabled="['uploading', 'processing'].includes(tryOnStatus)" @click="generateTryOn">Приміряти</button>
            <button v-else type="button" class="button" @click="resetTryOn">Спробувати інше фото</button>
          </div>
          <p class="virtual-try-on-privacy">Завантажуючи фото, ви підтверджуєте право на його використання для цієї примірки. Фото приватне й автоматично видаляється протягом 24 годин. Результат є AI-візуалізацією.</p>
        </section>
      </div>
      <div v-if="sizeGuideOpen" class="size-guide-overlay" role="presentation" tabindex="-1" autofocus @click.self="sizeGuideOpen = false" @keydown.esc="sizeGuideOpen = false">
        <section class="size-guide-modal" role="dialog" aria-modal="true" aria-labelledby="size-guide-title">
          <button type="button" class="size-guide-close" aria-label="Закрити" @click="sizeGuideOpen = false">×</button>
          <h2 id="size-guide-title">{{ sizeGuideContent.title }}</h2>
          <p>{{ sizeGuideContent.text }}</p>
          <img :src="sizeGuideContent.image" :alt="sizeGuideContent.alt" loading="lazy">
        </section>
      </div>
    </Teleport>
  </StoreLayout>
</template>
