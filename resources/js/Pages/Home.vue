<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import StoreLayout from '../Layouts/StoreLayout.vue';

const props = defineProps<{ categories: any[], newProducts:any[], hitProducts:any[], homepage:any }>();

const instagramUrl = 'https://www.instagram.com/lamari_jewelry/';
const siteUrl = computed(() => String((usePage().props as any).siteUrl || '').replace(/\/$/, ''));
const openFaq = ref<number | null>(null);
const addingProduct = ref<number | null>(null);
const asset = (url:string) => url?.startsWith('http') || url?.startsWith('/') ? url : `/storage/${url}`;
const pageAsset = (url:string) => !url ? '' : (url.startsWith('http') || url.startsWith('/')) ? url : `/storage/${url}`;
const productImage = (product:any) => asset(product.media?.find((item:any) => item.type === 'image')?.url || product.image_url);
const price = (product:any) => product.variants?.[0]?.effective_price_amount ?? product.variants?.[0]?.price_amount ?? 0;
const originalPrice = (product:any) => product.variants?.[0]?.discount_percentage
  ? product.variants[0].original_price_amount
  : product.compare_at_price_amount;
const availableVariant = (product:any) => product.variants?.find((variant:any) =>
  variant.is_active && variant.stock_on_hand > variant.stock_reserved
);
const addToCart = (product:any) => {
  const variant = availableVariant(product);
  if (!variant || addingProduct.value) return;
  addingProduct.value = product.id;
  router.post(`/cart/${variant.id}`, { quantity: 1 }, {
    preserveScroll: true,
    onFinish: () => addingProduct.value = null,
  });
};
const fallbackCategoryImages:Record<string,string> = {
  necklaces:'/images/home/categories/necklaces.jpg', chokers:'/images/home/categories/chokers.jpg',
  earrings:'/images/home/categories/earrings.jpg', chains:'/images/home/categories/chains.jpg',
  bracelets:'/images/home/categories/bracelets.jpg', anklets:'/images/home/categories/anklets.jpeg',
  rings:'/images/home/categories/rings.jpg', sets:'/images/home/categories/sets.jpg',
  summer:'/images/home/categories/summer.jpg', pins:'/images/home/categories/pins.jpg',
};
const categoryCards = computed(() => props.categories.map(item => ({
  ...item,
  image: item.image_url ? pageAsset(item.image_url) : fallbackCategoryImages[item.slug],
  products: item.member_products || [],
})).filter(item => item.image));
const faqs = computed(() => (props.homepage?.faq_items || []).map((item:any) => ({ q:item.question, a:item.answer })));
</script>

<template>
  <Head>
    <title>Авторські прикраси ручної роботи</title>
    <meta name="description" content="Lamari Jewelry — авторські прикраси ручної роботи: кольє, чокери, сережки, браслети та каблучки." />
    <link rel="canonical" :href="`${siteUrl}/`" />
    <meta property="og:title" content="Lamari Jewelry" />
  </Head>
  <StoreLayout home-overlay>
    <Link :href="homepage?.hero_link || '/catalog'" class="home-campaign" aria-label="Перейти до каталогу всіх товарів">
      <img
        class="home-campaign-desktop"
        :src="pageAsset(homepage?.desktop_hero_image || '/images/home/summer-collection-desktop.jpg?v=2')"
        alt="Літня колекція Lamari Jewelry"
        loading="eager"
        fetchpriority="high"
      >
      <video
        :src="pageAsset(homepage?.mobile_hero_video || '/images/home/hero-video.mp4')"
        :poster="pageAsset(homepage?.mobile_hero_poster || '/images/home/hero-video-first-frame.webp')"
        autoplay
        muted
        loop
        playsinline
        preload="metadata"
        aria-hidden="true"
      ></video>
    </Link>

    <div class="ticker desktop-home-ticker" aria-label="Безкоштовне брендоване пакування">
      <div class="ticker-track">
        <span v-for="index in 4" :key="index">{{ homepage?.ticker_text || 'БЕЗКОШТОВНЕ БРЕНДОВАНЕ ПАКУВАННЯ' }}</span>
      </div>
    </div>

    <section v-if="homepage?.show_new_products !== false && newProducts.length" class="home-showcase">
      <div class="home-section-heading"><h2>{{ homepage?.new_products_title || 'Новинки' }}</h2><Link href="/catalog?sort=newest">Переглянути всі</Link></div>
      <div class="home-products">
        <article v-for="product in newProducts" :key="product.id" class="home-product-card">
          <Link :href="`/products/${product.slug}`" class="home-product-link">
            <div class="home-product-image"><img :src="productImage(product)" :alt="product.name" loading="lazy"><span>NEW</span></div>
            <h3>{{ product.name }}</h3>
          </Link>
          <div class="home-product-meta">
            <Link :href="`/products/${product.slug}`" class="home-product-price"><del v-if="originalPrice(product)">{{ (originalPrice(product)/100).toLocaleString('uk-UA') }} ₴</del><span>{{ (price(product)/100).toLocaleString('uk-UA') }} ₴</span></Link>
            <button type="button" class="catalog-add-button" :disabled="!availableVariant(product) || addingProduct === product.id" :aria-label="!availableVariant(product) ? 'Немає в наявності' : (addingProduct === product.id ? 'Додаємо в кошик' : 'Додати в кошик')" @click="addToCart(product)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.3 8H6.1M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg><span class="catalog-add-plus" aria-hidden="true">+</span></button>
          </div>
        </article>
      </div>
    </section>

    <section v-if="homepage?.show_hit_products !== false && hitProducts.length" class="home-showcase">
      <div class="home-section-heading"><h2>{{ homepage?.hit_products_title || 'Хіти продажів' }}</h2><Link href="/catalog">Переглянути всі</Link></div>
      <div class="home-products">
        <article v-for="product in hitProducts" :key="product.id" class="home-product-card">
          <Link :href="`/products/${product.slug}`" class="home-product-link">
            <div class="home-product-image"><img :src="productImage(product)" :alt="product.name" loading="lazy"><span class="hit">ХІТ</span></div>
            <h3>{{ product.name }}</h3>
          </Link>
          <div class="home-product-meta">
            <Link :href="`/products/${product.slug}`" class="home-product-price"><del v-if="originalPrice(product)">{{ (originalPrice(product)/100).toLocaleString('uk-UA') }} ₴</del><span>{{ (price(product)/100).toLocaleString('uk-UA') }} ₴</span></Link>
            <button type="button" class="catalog-add-button" :disabled="!availableVariant(product) || addingProduct === product.id" :aria-label="!availableVariant(product) ? 'Немає в наявності' : (addingProduct === product.id ? 'Додаємо в кошик' : 'Додати в кошик')" @click="addToCart(product)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.3 8H6.1M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg><span class="catalog-add-plus" aria-hidden="true">+</span></button>
          </div>
        </article>
      </div>
    </section>

    <section class="home-categories">
      <article v-for="item in categoryCards" :key="item.slug" class="home-category-section" :class="{ 'has-products': item.products.length }">
        <Link :href="`/categories/${item.slug}`" class="home-category-card">
          <img :src="item.image" :alt="item.name" loading="lazy">
          <strong>{{ item.name }}</strong><span aria-hidden="true">⟶</span>
        </Link>
        <div v-if="item.products.length" class="home-category-products">
          <article v-for="product in item.products.slice(0, 4)" :key="product.id" class="home-category-product">
            <Link :href="`/products/${product.slug}`" class="home-category-product-link">
              <div class="home-category-product-image"><img :src="productImage(product)" :alt="product.name" loading="lazy"></div>
              <div class="home-category-product-info">
              <h3>{{ product.name }}</h3>
              <p><del v-if="originalPrice(product)">{{ (originalPrice(product)/100).toLocaleString('uk-UA') }} ₴</del>{{ (price(product)/100).toLocaleString('uk-UA') }} ₴</p>
              </div>
            </Link>
            <button type="button" :disabled="!availableVariant(product) || addingProduct === product.id" @click="addToCart(product)">{{ availableVariant(product) ? (addingProduct === product.id ? 'Додаємо…' : 'Додати в кошик') : 'Немає в наявності' }}</button>
          </article>
        </div>
      </article>
    </section>

    <section id="faq" class="home-faq">
      <h2>Поширені питання</h2>
      <div class="faq-list">
        <article v-for="(faq,index) in faqs" :key="faq.q" :class="{ open: openFaq === index }">
          <button type="button" :aria-expanded="openFaq === index" @click="openFaq = openFaq === index ? null : index"><span>{{ faq.q }}</span><b>{{ openFaq === index ? '−' : '+' }}</b></button>
          <p v-if="openFaq === index">{{ faq.a }}</p>
        </article>
      </div>
    </section>

    <section class="home-instagram">
      <div class="instagram-mark">◎</div>
      <h2>{{ homepage?.instagram_title || 'Ви і Lamari Jewelry' }}</h2>
      <p>{{ homepage?.instagram_text }}</p>
      <div class="instagram-gallery">
        <a v-for="(image,index) in (homepage?.instagram_images || [])" :key="image" :href="instagramUrl" target="_blank" rel="noopener" aria-label="Відкрити Instagram Lamari Jewelry">
          <img :src="pageAsset(image)" :alt="`Відгук клієнтки Lamari ${index + 1}`" loading="lazy">
        </a>
      </div>
      <a class="instagram-button" :href="instagramUrl" target="_blank" rel="noopener">Наш Instagram</a>
    </section>
  </StoreLayout>
</template>
