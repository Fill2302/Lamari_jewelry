import { t as StoreLayout_default } from "./StoreLayout-Wb-sXCqW.js";
import { Fragment, Teleport, computed, createBlock, createCommentVNode, createTextVNode, createVNode, defineComponent, nextTick, onMounted, onUnmounted, openBlock, ref, renderList, resolveDynamicComponent, toDisplayString, unref, useSSRContext, vModelSelect, withCtx, withDirectives, withKeys, withModifiers } from "vue";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { ssrIncludeBooleanAttr, ssrInterpolate, ssrLooseContain, ssrLooseEqual, ssrRenderAttr, ssrRenderClass, ssrRenderComponent, ssrRenderList, ssrRenderStyle, ssrRenderTeleport, ssrRenderVNode } from "vue/server-renderer";
//#region resources/js/Pages/Product.vue?vue&type=script&setup=true&lang.ts
var monoInstallmentsIcon = "/images/payment/mono-installments.svg";
var privatInstallmentsIcon = "/images/payment/privat-installments.svg";
var Product_vue_vue_type_script_setup_true_lang_default = /*@__PURE__*/ defineComponent({
	__name: "Product",
	__ssrInlineRender: true,
	props: {
		product: {},
		recommendedProducts: {},
		bundleProducts: {},
		productCardSetting: {}
	},
	setup(__props) {
		const p = __props;
		const isLetterVariant = (variant) => /^\p{L}$/u.test(String(variant?.name || "").trim());
		const letterVariants = computed(() => p.product.variants.filter(isLetterVariant));
		const requiresLetterChoice = computed(() => letterVariants.value.length > 0);
		const primaryVariants = computed(() => requiresLetterChoice.value ? p.product.variants.filter((variant) => !isLetterVariant(variant)) : p.product.variants);
		const selected = ref(primaryVariants.value[0]?.id);
		const selectedLetter = ref("");
		const showVariantSelector = computed(() => !(p.product.variants.length === 1 && /^Стандарт(?:н(?:ий|а|е))?$/iu.test(String(p.product.variants[0]?.name || "").trim())));
		const form = useForm({
			quantity: 1,
			letter: ""
		});
		const add = () => {
			if (!selected.value || requiresLetterChoice.value && !selectedLetter.value) return;
			form.letter = selectedLetter.value;
			form.post(`/cart/${selected.value}`, { preserveScroll: true });
		};
		const asset = (url) => !url ? "" : url.startsWith("http") ? url : `/storage/${url}`;
		const media = computed(() => p.product.media?.length ? p.product.media : [{
			type: "image",
			url: p.product.image_url,
			alt: p.product.name
		}]);
		const carouselMedia = computed(() => media.value.length > 1 ? [
			{
				...media.value[media.value.length - 1],
				cloneKey: "last-clone"
			},
			...media.value.map((item, index) => ({
				...item,
				cloneKey: `media-${item.id || item.url}-${index}`
			})),
			{
				...media.value[0],
				cloneKey: "first-clone"
			}
		] : media.value.map((item) => ({
			...item,
			cloneKey: `media-${item.id || item.url}`
		})));
		const gallery = ref(null);
		const buyButton = ref(null);
		const showStickyBuy = ref(false);
		const sizeGuideOpen = ref(false);
		const tryOnOpen = ref(false);
		const tryOnPhoto = ref(null);
		const tryOnPreview = ref("");
		const tryOnResult = ref("");
		const tryOnStatus = ref("idle");
		const tryOnMessage = ref("");
		let tryOnPoll;
		const tryOnTypes = [
			"necklace",
			"earrings",
			"bracelet",
			"set_2",
			"set_3"
		];
		const tryOnEnabled = computed(() => Boolean(p.product.virtual_try_on_enabled && tryOnTypes.includes(p.product.virtual_try_on_type)));
		const tryOnTitle = computed(() => ({
			necklace: "Приміряти кольє",
			earrings: "Приміряти сережки",
			bracelet: "Приміряти браслет",
			set_2: "Приміряти кольє та сережки",
			set_3: "Приміряти кольє, сережки та браслет"
		})[p.product.virtual_try_on_type] || "Приміряти прикрасу");
		const tryOnLead = computed(() => ({
			necklace: "Завантажте своє фото без прикрас, де добре видно шию — Lamari автоматично приміряє це кольє.",
			earrings: "Завантажте своє фото без прикрас, де добре видно обличчя та вуха — Lamari автоматично приміряє ці сережки.",
			bracelet: "Завантажте своє фото без прикрас, де добре видно хоча б одне зап’ястя — Lamari автоматично приміряє цей браслет.",
			set_2: "Завантажте своє фото без прикрас, де добре видно обличчя, шию та вуха — Lamari одночасно приміряє кольє та сережки.",
			set_3: "Завантажте своє фото без прикрас, де добре видно обличчя, шию, вуха та хоча б одне зап’ястя — Lamari одночасно приміряє всі три вироби."
		})[p.product.virtual_try_on_type] || "Завантажте своє фото без прикрас — Lamari автоматично приміряє цей виріб.");
		const readTryOnResponse = async (response) => {
			if (response.headers.get("content-type")?.includes("application/json")) return response.json();
			return {};
		};
		const resetTryOn = () => {
			clearTimeout(tryOnPoll);
			if (tryOnPreview.value) URL.revokeObjectURL(tryOnPreview.value);
			tryOnPhoto.value = null;
			tryOnPreview.value = "";
			tryOnResult.value = "";
			tryOnStatus.value = "idle";
			tryOnMessage.value = "";
		};
		const selectTryOnPhoto = (event) => {
			const file = event.target.files?.[0] || null;
			resetTryOn();
			if (!file) return;
			if (file.size > 8 * 1024 * 1024) {
				tryOnStatus.value = "failed";
				tryOnMessage.value = "Фото має бути не більше 8 МБ.";
				return;
			}
			tryOnPhoto.value = file;
			tryOnPreview.value = URL.createObjectURL(file);
		};
		const pollTryOn = async (token) => {
			try {
				const response = await fetch(`/virtual-try-ons/${token}`, { headers: { Accept: "application/json" } });
				if (!response.ok) throw new Error();
				const data = await readTryOnResponse(response);
				if (data.status === "completed") {
					tryOnStatus.value = "completed";
					tryOnResult.value = `${data.result_url}?v=${Date.now()}`;
					return;
				}
				if (data.status === "failed") {
					tryOnStatus.value = "failed";
					tryOnMessage.value = data.message || "Не вдалося створити примірку. Спробуйте інше фото.";
					return;
				}
				tryOnStatus.value = "processing";
				tryOnPoll = setTimeout(() => pollTryOn(token), 2500);
			} catch {
				tryOnStatus.value = "failed";
				tryOnMessage.value = "Не вдалося перевірити результат. Спробуйте ще раз.";
			}
		};
		const generateTryOn = async () => {
			if (!tryOnPhoto.value || ["uploading", "processing"].includes(tryOnStatus.value)) return;
			tryOnStatus.value = "uploading";
			tryOnMessage.value = "";
			const body = new FormData();
			body.append("photo", tryOnPhoto.value);
			if (selected.value) body.append("variant_id", String(selected.value));
			const csrf = document.querySelector("meta[name=\"csrf-token\"]")?.content || "";
			try {
				const response = await fetch(`/products/${p.product.slug}/virtual-try-on`, {
					method: "POST",
					headers: {
						Accept: "application/json",
						"X-CSRF-TOKEN": csrf
					},
					body
				});
				const data = await readTryOnResponse(response);
				if (!response.ok) {
					const message = response.status === 429 ? "Ви вже використали 3 примірки за останню годину. Спробуйте знову трохи пізніше." : data.message || Object.values(data.errors || {})[0] || "Не вдалося завантажити фото.";
					throw new Error(message);
				}
				tryOnStatus.value = "processing";
				await pollTryOn(data.token);
			} catch (error) {
				tryOnStatus.value = "failed";
				tryOnMessage.value = String(error?.message || "Не вдалося запустити примірку.");
			}
		};
		const favorites = ref([]);
		const isFavorite = computed(() => favorites.value.includes(p.product.id));
		const toggleFavorite = (productId = p.product.id) => {
			const next = favorites.value.includes(productId) ? favorites.value.filter((id) => id !== productId) : [...favorites.value, productId];
			localStorage.setItem("lamari-favorites", JSON.stringify(next));
			favorites.value = next;
			window.dispatchEvent(new Event("lamari-favorites"));
		};
		const relatedImage = (product) => asset(product.media?.find((item) => item.type === "image")?.url || product.image_url);
		const relatedVariant = (product) => product.variants?.find((variant) => variant.is_active && variant.stock_on_hand > variant.stock_reserved);
		const relatedPrice = (product) => relatedVariant(product)?.effective_price_amount ?? relatedVariant(product)?.price_amount ?? 0;
		const addRelated = (product) => {
			const variant = relatedVariant(product);
			if (variant) router.post(`/cart/${variant.id}`, { quantity: 1 }, { preserveScroll: true });
		};
		const activeMedia = ref(0);
		const zoomKey = ref(null);
		const zoomScale = ref(1);
		const zoomX = ref(0);
		const zoomY = ref(0);
		let pinchStartDistance = 0;
		let pinchStartScale = 1;
		let panStartX = 0;
		let panStartY = 0;
		let panOriginX = 0;
		let panOriginY = 0;
		const touchDistance = (touches) => Math.hypot(touches[0].clientX - touches[1].clientX, touches[0].clientY - touches[1].clientY);
		const resetZoom = () => {
			zoomKey.value = null;
			zoomScale.value = 1;
			zoomX.value = 0;
			zoomY.value = 0;
			pinchStartDistance = 0;
		};
		const imageTransform = (key) => key === zoomKey.value ? { transform: `translate3d(${zoomX.value}px, ${zoomY.value}px, 0) scale(${zoomScale.value})` } : void 0;
		const startImageGesture = (event, key) => {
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
		const moveImageGesture = (event, key) => {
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
		const endImageGesture = (event) => {
			if (event.touches.length === 0 && zoomScale.value <= 1.02) resetZoom();
			if (event.touches.length === 1 && zoomScale.value > 1) {
				panStartX = event.touches[0].clientX;
				panStartY = event.touches[0].clientY;
				panOriginX = zoomX.value;
				panOriginY = zoomY.value;
			}
		};
		let scrollTimer;
		const scrollToPhysical = (index, behavior = "auto") => {
			const element = gallery.value;
			if (!element) return;
			element.scrollTo({
				left: index * element.clientWidth,
				behavior
			});
		};
		const goToMedia = (index) => {
			resetZoom();
			const count = media.value.length;
			if (count < 2) return;
			if (index < 0) return scrollToPhysical(0, "smooth");
			if (index >= count) return scrollToPhysical(count + 1, "smooth");
			scrollToPhysical(index + 1, "smooth");
		};
		const updateActiveMedia = () => {
			const element = gallery.value;
			if (!element || media.value.length < 2) return;
			const physicalIndex = Math.round(element.scrollLeft / element.clientWidth);
			if (physicalIndex !== activeMedia.value + 1 && zoomScale.value === 1) resetZoom();
			activeMedia.value = physicalIndex === 0 ? media.value.length - 1 : physicalIndex === media.value.length + 1 ? 0 : physicalIndex - 1;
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
			const headerBottom = document.querySelector("header")?.getBoundingClientRect().bottom ?? 0;
			showStickyBuy.value = buttonTop <= headerBottom;
		};
		onMounted(() => {
			try {
				favorites.value = JSON.parse(localStorage.getItem("lamari-favorites") || "[]");
			} catch {
				favorites.value = [];
			}
			nextTick(() => {
				if (media.value.length > 1) scrollToPhysical(1);
				updateStickyBuy();
			});
			window.addEventListener("scroll", updateStickyBuy, { passive: true });
			window.addEventListener("resize", updateStickyBuy);
		});
		onUnmounted(() => {
			window.removeEventListener("scroll", updateStickyBuy);
			window.removeEventListener("resize", updateStickyBuy);
			clearTimeout(tryOnPoll);
			if (tryOnPreview.value) URL.revokeObjectURL(tryOnPreview.value);
		});
		const selectedVariant = computed(() => p.product.variants.find((v) => v.id === selected.value));
		const displaySku = (variant) => /^\d+\s*см$/iu.test(variant?.name || "") ? String(variant?.sku || "").replace(/-\d+$/u, "") : String(variant?.sku || "");
		const productSku = computed(() => displaySku(p.product.variants[0]));
		const compareAtPrice = computed(() => Number(selectedVariant.value?.discount_percentage ? selectedVariant.value.original_price_amount : p.product.compare_at_price_amount || 0));
		const currentPrice = computed(() => Number(selectedVariant.value?.effective_price_amount ?? selectedVariant.value?.price_amount ?? 0));
		const installmentCount = ref(4);
		const installmentPrice = computed(() => Math.ceil(currentPrice.value / installmentCount.value / 100) * 100);
		const bundleItems = computed(() => [p.product, ...p.bundleProducts]);
		const bundleOriginalTotal = computed(() => bundleItems.value.reduce((sum, item) => {
			if (item.id === p.product.id) return sum + currentPrice.value;
			return sum + relatedPrice(item);
		}, 0));
		const bundleDiscount = computed(() => Math.min(100, Math.max(0, Number(p.product.bundle_discount_percentage || 0))));
		const bundleTotal = computed(() => Math.round(bundleOriginalTotal.value * (100 - bundleDiscount.value) / 100));
		const bundleSaving = computed(() => bundleOriginalTotal.value - bundleTotal.value);
		const addBundle = () => {
			const relatedVariantIds = p.bundleProducts.map((item) => relatedVariant(item)?.id).filter(Boolean);
			if (selected.value && relatedVariantIds.length === p.bundleProducts.length) router.post(`/cart/${selected.value}/bundle`, { related_variant_ids: relatedVariantIds }, { preserveScroll: true });
		};
		const discountLabel = computed(() => {
			if (!compareAtPrice.value || !currentPrice.value || compareAtPrice.value <= currentPrice.value) return "";
			return p.product.catalog_badges?.find((badge) => badge.type === "sale")?.label || `-${Math.round((1 - currentPrice.value / compareAtPrice.value) * 100)}%`;
		});
		const defaultProductCardSetting = {
			characteristics_title: "Характеристики",
			description_title: "Опис товару",
			packaging_title: "Упаковка",
			care_title: "Догляд",
			care_text: "Зберігайте прикраси окремо в сухому місці. Уникайте контакту з парфумами, косметикою та побутовою хімією. Після носіння протирайте виріб м’якою сухою серветкою.",
			delivery_payment_title: "Доставка та оплата",
			delivery_text: "Доставка по Україні здійснюється Новою поштою. Також доступна міжнародна доставка. Точний спосіб, вартість і термін доставки будуть зазначені під час оформлення замовлення.",
			payment_text: "Замовлення можна оплатити банківською карткою, через Apple Pay або Google Pay. Також доступні передплата та оплата частинами.",
			warranty_question: "Яка гарантія на вироби?",
			warranty_answer: "На всі прикраси LAMARI діє гарантія 1 місяць. Якщо протягом цього часу виявиться виробничий дефект, ми безкоштовно відремонтуємо або замінимо виріб. Гарантія не поширюється на механічні пошкодження та пошкодження через недотримання рекомендацій із догляду.",
			returns_question: "Чи можу я обміняти або повернути товар?",
			returns_answer: "Так, ви можете обміняти товар на інший або повернути його протягом 14 днів із моменту отримання.",
			water_question: "Чи можна мочити прикраси?",
			water_answer: "Прикраси з ювелірної сталі можна мочити та носити не знімаючи. Прикраси з покриттям золотом або родієм рекомендуємо знімати перед душем, морем чи басейном, щоб вони якомога довше зберігали свій початковий вигляд.",
			tarnish_question: "Чи темніють прикраси?",
			tarnish_answer: "Наші прикраси не темніють. За умови дотримання рекомендацій із догляду та правильного зберігання вони довго зберігатимуть свій початковий вигляд."
		};
		const productCardSetting = computed(() => ({
			...defaultProductCardSetting,
			...p.productCardSetting || {}
		}));
		const productFaqs = computed(() => [
			{
				question: productCardSetting.value.warranty_question,
				answer: productCardSetting.value.warranty_answer
			},
			{
				question: productCardSetting.value.returns_question,
				answer: productCardSetting.value.returns_answer
			},
			{
				question: productCardSetting.value.water_question,
				answer: productCardSetting.value.water_answer
			},
			{
				question: productCardSetting.value.tarnish_question,
				answer: productCardSetting.value.tarnish_answer
			}
		]);
		const deliveryPaymentText = computed(() => [productCardSetting.value.delivery_text, productCardSetting.value.payment_text]);
		const careText = computed(() => p.product.care_text?.trim() || productCardSetting.value.care_text);
		const sizeGuideKind = computed(() => {
			if ([
				"necklace",
				"bracelet",
				"ring"
			].includes(p.product.size_guide_type)) return p.product.size_guide_type;
			const slug = p.product.category?.parent?.slug || p.product.category?.slug;
			if ([
				"necklaces",
				"chokers",
				"chains"
			].includes(slug)) return "necklace";
			if (["bracelets", "anklets"].includes(slug)) return "bracelet";
			if (slug === "rings") return "ring";
			return null;
		});
		const showSizeGuide = computed(() => Boolean(p.product.size_guide_enabled && sizeGuideKind.value));
		const sizeGuideLabel = computed(() => {
			return p.product.size_guide_label?.trim() || "Виберіть розмір";
		});
		const sizeGuideContent = computed(() => ({
			necklace: {
				title: "Як визначити розмір кольє або ланцюжка",
				text: "Зробити це нескладно в домашніх умовах. Оберніть нитку навколо шиї та зафіксуйте її на потрібному місці. Зробіть позначку й прикладіть нитку до лінійки. Або виміряйте шию впритул сантиметровою стрічкою. До отриманого значення додайте 10 см — так ви отримаєте комфортний розмір кольє.",
				image: "/images/product/necklace-size-guide.jpg",
				alt: "Як виміряти обхват шиї сантиметровою стрічкою"
			},
			bracelet: {
				title: "Як визначити розмір браслета",
				text: "Виміряйте зап’ястя впритул за виступаючою кісточкою сантиметром або звичайною ниткою. Якщо вимірювали ниткою, прикладіть її до лінійки та оберіть відповідний розмір. Необхідний запас ми додамо самі залежно від обраного виробу.",
				image: "/images/product/bracelet-size-guide.jpg",
				alt: "Як виміряти обхват зап’ястя"
			},
			ring: {
				title: "Як визначити розмір каблучки",
				text: "Виміряйте внутрішній діаметр каблучки, яка вам підходить, або обгорніть палець ниткою без надмірного натягу. Виміряйте отриману довжину лінійкою та звірте її з розмірною підказкою.",
				image: "/images/product/ring-size-guide.jpg",
				alt: "Як визначити розмір каблучки"
			}
		})[sizeGuideKind.value || "necklace"]);
		const siteUrl = computed(() => String(usePage().props.siteUrl || "").replace(/\/$/, ""));
		const canonicalUrl = computed(() => `${siteUrl.value}/products/${p.product.slug}`);
		const offerVariant = computed(() => p.product.variants.find((variant) => variant.is_active) || p.product.variants[0]);
		const schema = computed(() => ({
			"@context": "https://schema.org",
			"@type": "Product",
			name: p.product.name,
			image: media.value.filter((m) => m.type === "image").map((m) => asset(m.url)),
			description: p.product.seo_description || p.product.description,
			sku: productSku.value,
			brand: {
				"@type": "Brand",
				name: "Lamari Jewelry"
			},
			offers: {
				"@type": "Offer",
				url: canonicalUrl.value,
				priceCurrency: "UAH",
				price: (offerVariant.value?.effective_price_amount ?? offerVariant.value?.price_amount ?? 0) / 100,
				availability: offerVariant.value?.stock_on_hand > offerVariant.value?.stock_reserved ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
				itemCondition: "https://schema.org/NewCondition"
			}
		}));
		return (_ctx, _push, _parent, _attrs) => {
			_push(`<!--[-->`);
			_push(ssrRenderComponent(unref(Head), null, {
				default: withCtx((_, _push, _parent, _scopeId) => {
					if (_push) {
						_push(`<title${_scopeId}>${ssrInterpolate(__props.product.seo_title || __props.product.name)}</title><meta name="description"${ssrRenderAttr("content", __props.product.seo_description || __props.product.description)}${_scopeId}><link rel="canonical"${ssrRenderAttr("href", canonicalUrl.value)}${_scopeId}><meta property="og:type" content="product"${_scopeId}><meta property="og:title"${ssrRenderAttr("content", __props.product.name)}${_scopeId}><meta property="og:url"${ssrRenderAttr("content", canonicalUrl.value)}${_scopeId}>`);
						ssrRenderVNode(_push, createVNode(resolveDynamicComponent("script"), { type: "application/ld+json" }, {
							default: withCtx((_, _push, _parent, _scopeId) => {
								if (_push) _push(`${ssrInterpolate(JSON.stringify(schema.value))}`);
								else return [createTextVNode(toDisplayString(JSON.stringify(schema.value)), 1)];
							}),
							_: 1
						}), _parent, _scopeId);
					} else return [
						createVNode("title", null, toDisplayString(__props.product.seo_title || __props.product.name), 1),
						createVNode("meta", {
							name: "description",
							content: __props.product.seo_description || __props.product.description
						}, null, 8, ["content"]),
						createVNode("link", {
							rel: "canonical",
							href: canonicalUrl.value
						}, null, 8, ["href"]),
						createVNode("meta", {
							property: "og:type",
							content: "product"
						}),
						createVNode("meta", {
							property: "og:title",
							content: __props.product.name
						}, null, 8, ["content"]),
						createVNode("meta", {
							property: "og:url",
							content: canonicalUrl.value
						}, null, 8, ["content"]),
						(openBlock(), createBlock(resolveDynamicComponent("script"), { type: "application/ld+json" }, {
							default: withCtx(() => [createTextVNode(toDisplayString(JSON.stringify(schema.value)), 1)]),
							_: 1
						}))
					];
				}),
				_: 1
			}, _parent));
			_push(ssrRenderComponent(StoreLayout_default, null, {
				default: withCtx((_, _push, _parent, _scopeId) => {
					if (_push) {
						_push(`<div class="breadcrumbs"${_scopeId}>`);
						_push(ssrRenderComponent(unref(Link), { href: "/" }, {
							default: withCtx((_, _push, _parent, _scopeId) => {
								if (_push) _push(`Головна`);
								else return [createTextVNode("Головна")];
							}),
							_: 1
						}, _parent, _scopeId));
						_push(` / `);
						_push(ssrRenderComponent(unref(Link), { href: `/categories/${__props.product.category.parent?.slug || __props.product.category.slug}` }, {
							default: withCtx((_, _push, _parent, _scopeId) => {
								if (_push) _push(`${ssrInterpolate(__props.product.category.parent?.name || __props.product.category.name)}`);
								else return [createTextVNode(toDisplayString(__props.product.category.parent?.name || __props.product.category.name), 1)];
							}),
							_: 1
						}, _parent, _scopeId));
						_push(` / ${ssrInterpolate(__props.product.name)}</div><section class="product-lace"${_scopeId}><div class="product-gallery"${_scopeId}>`);
						if (discountLabel.value) _push(`<span class="product-sale-badge"${_scopeId}>${ssrInterpolate(discountLabel.value)}</span>`);
						else _push(`<!---->`);
						_push(`<div class="${ssrRenderClass([{ "is-image-zoomed": zoomScale.value > 1 }, "media-carousel"])}"${_scopeId}><!--[-->`);
						ssrRenderList(carouselMedia.value, (item) => {
							_push(`<figure class="${ssrRenderClass({ "carousel-clone": item.cloneKey.includes("clone") })}"${_scopeId}>`);
							if (item.type === "image") _push(`<img${ssrRenderAttr("src", asset(item.url))}${ssrRenderAttr("alt", item.alt || __props.product.name)} style="${ssrRenderStyle(imageTransform(item.cloneKey))}" loading="lazy"${_scopeId}>`);
							else _push(`<video${ssrRenderAttr("src", asset(item.url))}${ssrRenderAttr("poster", asset(item.poster_url))} muted autoplay loop playsinline disablepictureinpicture disableremoteplayback tabindex="-1" preload="auto"${_scopeId}>Ваш браузер не підтримує відео.</video>`);
							_push(`</figure>`);
						});
						_push(`<!--]--></div>`);
						if (media.value.length > 1) {
							_push(`<!--[--><button class="gallery-arrow gallery-prev" aria-label="Попереднє медіа"${_scopeId}>←</button><button class="gallery-arrow gallery-next" aria-label="Наступне медіа"${_scopeId}>→</button><div class="gallery-dots"${_scopeId}><!--[-->`);
							ssrRenderList(media.value, (_, index) => {
								_push(`<button class="${ssrRenderClass({ active: activeMedia.value === index })}"${ssrRenderAttr("aria-label", `Медіа ${index + 1}`)}${_scopeId}></button>`);
							});
							_push(`<!--]--></div><!--]-->`);
						} else _push(`<!---->`);
						_push(`</div><aside class="${ssrRenderClass([{ "buy-panel--single-standard": !showVariantSelector.value }, "buy-panel"])}"${_scopeId}><button class="${ssrRenderClass([{ active: isFavorite.value }, "product-favorite"])}"${ssrRenderAttr("aria-label", isFavorite.value ? "Видалити з обраного" : "Додати в обране")}${_scopeId}><svg viewBox="0 0 24 24"${_scopeId}><path d="M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"${_scopeId}></path></svg></button><h1${_scopeId}>${ssrInterpolate(__props.product.name)}</h1><p class="sku"${_scopeId}>Артикул ${ssrInterpolate(productSku.value)} · <span class="in-stock"${_scopeId}>В наявності</span></p><p class="${ssrRenderClass([{ "product-sale-price": compareAtPrice.value }, "price"])}"${_scopeId}>`);
						if (compareAtPrice.value) _push(`<del${_scopeId}>${ssrInterpolate((compareAtPrice.value / 100).toLocaleString("uk-UA"))} ₴</del>`);
						else _push(`<!---->`);
						_push(`<span${_scopeId}>${ssrInterpolate((currentPrice.value / 100).toLocaleString("uk-UA"))} ₴</span></p><div class="installment-box"${_scopeId}><span${_scopeId}>від <b${_scopeId}>${ssrInterpolate((installmentPrice.value / 100).toLocaleString("uk-UA"))} ₴</b> / міс</span><select aria-label="Кількість платежів"${_scopeId}><option${ssrRenderAttr("value", 3)}${ssrIncludeBooleanAttr(Array.isArray(installmentCount.value) ? ssrLooseContain(installmentCount.value, 3) : ssrLooseEqual(installmentCount.value, 3)) ? " selected" : ""}${_scopeId}>3 платежі</option><option${ssrRenderAttr("value", 4)}${ssrIncludeBooleanAttr(Array.isArray(installmentCount.value) ? ssrLooseContain(installmentCount.value, 4) : ssrLooseEqual(installmentCount.value, 4)) ? " selected" : ""}${_scopeId}>4 платежі</option></select><div class="installment-banks" aria-label="Доступні банки"${_scopeId}><img${ssrRenderAttr("src", monoInstallmentsIcon)} alt="monobank — Покупка частинами"${_scopeId}><img${ssrRenderAttr("src", privatInstallmentsIcon)} alt="ПриватБанк — Оплата частинами"${_scopeId}></div></div>`);
						if (showSizeGuide.value) _push(`<div class="product-size-heading"${_scopeId}><p class="product-size-label"${_scopeId}>${ssrInterpolate(sizeGuideLabel.value)}</p><button type="button" class="product-size-guide"${_scopeId}>Як визначити розмір</button></div>`);
						else _push(`<!---->`);
						if (showVariantSelector.value) _push(`<span class="visually-hidden"${_scopeId}>Оберіть розмір</span>`);
						else _push(`<!---->`);
						if (showVariantSelector.value) {
							_push(`<div class="product-size-options"${_scopeId}><div class="variant-pills variant-pills--round"${_scopeId}><!--[-->`);
							ssrRenderList(primaryVariants.value, (v) => {
								_push(`<button class="${ssrRenderClass({ active: selected.value === v.id })}"${_scopeId}>${ssrInterpolate(v.name)}</button>`);
							});
							_push(`<!--]--></div></div>`);
						} else _push(`<!---->`);
						if (requiresLetterChoice.value) {
							_push(`<div class="product-letter-options"${_scopeId}><p class="product-letter-label"${_scopeId}>Виберіть літеру:</p><div class="variant-pills variant-pills--round"${_scopeId}><!--[-->`);
							ssrRenderList(letterVariants.value, (v) => {
								_push(`<button class="${ssrRenderClass({ active: selectedLetter.value === v.name })}"${_scopeId}>${ssrInterpolate(v.name)}</button>`);
							});
							_push(`<!--]--></div></div>`);
						} else _push(`<!---->`);
						_push(`<button class="button buy"${ssrIncludeBooleanAttr(unref(form).processing || !selected.value || requiresLetterChoice.value && !selectedLetter.value) ? " disabled" : ""}${_scopeId}>Оформити замовлення</button>`);
						if (tryOnEnabled.value) _push(`<button type="button" class="virtual-try-on-trigger"${_scopeId}><span${_scopeId}>✦</span> ${ssrInterpolate(tryOnTitle.value)} на своєму фото </button>`);
						else _push(`<!---->`);
						_push(`<div class="product-benefits"${_scopeId}><span class="benefit-package"${_scopeId}><b${_scopeId}>Подарункове пакування</b><small${_scopeId}>Безкоштовно</small></span><span class="benefit-delivery"${_scopeId}><b${_scopeId}>Швидка доставка</b><small${_scopeId}>Відправлення 1–2 дні</small></span><span class="benefit-warranty"${_scopeId}><b${_scopeId}>Гарантія 1 місяць</b><small${_scopeId}>На всі вироби</small></span></div>`);
						if (__props.bundleProducts.length) {
							_push(`<section class="bundle-box" aria-labelledby="bundle-title"${_scopeId}><div class="bundle-heading"${_scopeId}><div${_scopeId}><h2 id="bundle-title"${_scopeId}>Разом дешевше</h2><p${_scopeId}>Купуй комплектом та отримай знижку</p></div><span${_scopeId}>-${ssrInterpolate(bundleDiscount.value)}%</span></div><div class="bundle-content"${_scopeId}><div class="bundle-products"${_scopeId}><!--[-->`);
							ssrRenderList(bundleItems.value, (item, index) => {
								_push(`<!--[--><article${_scopeId}><img${ssrRenderAttr("src", item.id === __props.product.id ? asset(media.value.find((entry) => entry.type === "image")?.url || __props.product.image_url) : relatedImage(item))}${ssrRenderAttr("alt", item.name)}${_scopeId}><p${_scopeId}>${ssrInterpolate(item.name)}</p><b${_scopeId}>${ssrInterpolate(((item.id === __props.product.id ? currentPrice.value : relatedPrice(item)) / 100).toLocaleString("uk-UA"))} ₴</b></article>`);
								if (index < bundleItems.value.length - 1) _push(`<span class="bundle-plus"${_scopeId}>+</span>`);
								else _push(`<!---->`);
								_push(`<!--]-->`);
							});
							_push(`<!--]--></div><div class="bundle-summary"${_scopeId}><div${_scopeId}><del${_scopeId}>${ssrInterpolate((bundleOriginalTotal.value / 100).toLocaleString("uk-UA"))} ₴</del><small${_scopeId}>Вигода ${ssrInterpolate((bundleSaving.value / 100).toLocaleString("uk-UA"))} ₴</small><strong${_scopeId}>${ssrInterpolate((bundleTotal.value / 100).toLocaleString("uk-UA"))} ₴</strong></div><button type="button"${_scopeId}>Замовити комплект</button></div></div></section>`);
						} else _push(`<!---->`);
						if (__props.recommendedProducts.length) {
							_push(`<section class="complete-look" aria-labelledby="complete-look-title"${_scopeId}><h2 id="complete-look-title"${_scopeId}>Доповнити образ</h2><div class="complete-look-grid"${_scopeId}><!--[-->`);
							ssrRenderList(__props.recommendedProducts, (item) => {
								_push(`<article class="complete-look-card"${_scopeId}><div class="complete-look-image"${_scopeId}>`);
								_push(ssrRenderComponent(unref(Link), { href: `/products/${item.slug}` }, {
									default: withCtx((_, _push, _parent, _scopeId) => {
										if (_push) _push(`<img${ssrRenderAttr("src", relatedImage(item))}${ssrRenderAttr("alt", item.name)} loading="lazy"${_scopeId}>`);
										else return [createVNode("img", {
											src: relatedImage(item),
											alt: item.name,
											loading: "lazy"
										}, null, 8, ["src", "alt"])];
									}),
									_: 2
								}, _parent, _scopeId));
								_push(`<button type="button" class="${ssrRenderClass({ active: favorites.value.includes(item.id) })}"${ssrRenderAttr("aria-label", favorites.value.includes(item.id) ? "Видалити з обраного" : "Додати в обране")}${_scopeId}><svg viewBox="0 0 24 24"${_scopeId}><path d="M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"${_scopeId}></path></svg></button></div>`);
								_push(ssrRenderComponent(unref(Link), {
									href: `/products/${item.slug}`,
									class: "complete-look-name"
								}, {
									default: withCtx((_, _push, _parent, _scopeId) => {
										if (_push) _push(`${ssrInterpolate(item.name)}`);
										else return [createTextVNode(toDisplayString(item.name), 1)];
									}),
									_: 2
								}, _parent, _scopeId));
								_push(`<div class="complete-look-meta"${_scopeId}><p${_scopeId}>${ssrInterpolate((relatedPrice(item) / 100).toLocaleString("uk-UA"))} ₴</p><button type="button" class="complete-look-add"${ssrIncludeBooleanAttr(!relatedVariant(item)) ? " disabled" : ""} aria-label="Додати в кошик"${_scopeId}><svg viewBox="0 0 24 24" aria-hidden="true"${_scopeId}><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.3 8H6.1M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"${_scopeId}></path></svg><span aria-hidden="true"${_scopeId}>+</span></button></div></article>`);
							});
							_push(`<!--]--></div></section>`);
						} else _push(`<!---->`);
						_push(`<details open${_scopeId}><summary${_scopeId}>${ssrInterpolate(productCardSetting.value.characteristics_title)}</summary><dl${_scopeId}><!--[-->`);
						ssrRenderList(__props.product.characteristics, (value, key) => {
							_push(`<!--[--><dt${_scopeId}>${ssrInterpolate(key)}</dt><dd${_scopeId}>${ssrInterpolate(value)}</dd><!--]-->`);
						});
						_push(`<!--]--><dt${_scopeId}>Матеріал</dt><dd${_scopeId}>${ssrInterpolate(__props.product.material)}</dd></dl></details><details${_scopeId}><summary${_scopeId}>${ssrInterpolate(productCardSetting.value.description_title)}</summary><p${_scopeId}>${ssrInterpolate(__props.product.description)}</p></details><details${_scopeId}><summary${_scopeId}>${ssrInterpolate(productCardSetting.value.packaging_title)}</summary><p${_scopeId}>${ssrInterpolate(__props.product.packaging_text)}</p><img class="packaging-image"${ssrRenderAttr("src", "/images/product/lamari-packaging.webp")} alt="Подарункова брендована упаковка Lamari" loading="lazy"${_scopeId}></details><details${_scopeId}><summary${_scopeId}>${ssrInterpolate(productCardSetting.value.care_title)}</summary><p${_scopeId}>${ssrInterpolate(careText.value)}</p></details><details${_scopeId}><summary${_scopeId}>${ssrInterpolate(productCardSetting.value.delivery_payment_title)}</summary><!--[-->`);
						ssrRenderList(deliveryPaymentText.value, (paragraph) => {
							_push(`<p${_scopeId}>${ssrInterpolate(paragraph)}</p>`);
						});
						_push(`<!--]--></details><!--[-->`);
						ssrRenderList(productFaqs.value, (faq) => {
							_push(`<details class="product-faq"${_scopeId}><summary${_scopeId}>${ssrInterpolate(faq.question)}</summary><p${_scopeId}>${ssrInterpolate(faq.answer)}</p></details>`);
						});
						_push(`<!--]--></aside></section>`);
						if (showStickyBuy.value) {
							_push(`<div class="sticky-buy-bar"${_scopeId}><strong class="sticky-product-price"${_scopeId}>`);
							if (compareAtPrice.value) _push(`<del${_scopeId}>${ssrInterpolate((compareAtPrice.value / 100).toLocaleString("uk-UA"))} ₴</del>`);
							else _push(`<!---->`);
							_push(`<span${_scopeId}>${ssrInterpolate((currentPrice.value / 100).toLocaleString("uk-UA"))} ₴</span></strong><button class="button"${ssrIncludeBooleanAttr(unref(form).processing || !selected.value) ? " disabled" : ""}${_scopeId}>Додати в кошик</button></div>`);
						} else _push(`<!---->`);
						ssrRenderTeleport(_push, (_push) => {
							if (tryOnOpen.value) {
								_push(`<div class="virtual-try-on-overlay" role="presentation"${_scopeId}><section class="virtual-try-on-modal" role="dialog" aria-modal="true" aria-labelledby="virtual-try-on-title"${_scopeId}><button type="button" class="virtual-try-on-close" aria-label="Закрити"${_scopeId}>×</button><h2 id="virtual-try-on-title"${_scopeId}>${ssrInterpolate(tryOnTitle.value)}</h2><p class="virtual-try-on-lead"${_scopeId}>${ssrInterpolate(tryOnLead.value)}</p>`);
								if (!tryOnPreview.value) _push(`<label class="virtual-try-on-upload"${_scopeId}><input type="file" accept="image/jpeg,image/png,image/webp"${_scopeId}><strong${_scopeId}>Завантажити фото</strong><span${_scopeId}>JPG, PNG або WebP, до 8 МБ</span></label>`);
								else {
									_push(`<div class="virtual-try-on-compare"${_scopeId}><figure${_scopeId}><img${ssrRenderAttr("src", tryOnPreview.value)} alt="Ваше фото до примірки"${_scopeId}><figcaption${_scopeId}>Ваше фото</figcaption></figure>`);
									if (tryOnResult.value) _push(`<figure${_scopeId}><img${ssrRenderAttr("src", tryOnResult.value)}${ssrRenderAttr("alt", `${__props.product.name} на вашому фото`)}${_scopeId}><figcaption${_scopeId}>Результат примірки</figcaption></figure>`);
									else {
										_push(`<div class="${ssrRenderClass([{ processing: ["uploading", "processing"].includes(tryOnStatus.value) }, "virtual-try-on-result-placeholder"])}"${_scopeId}>`);
										if (["uploading", "processing"].includes(tryOnStatus.value)) _push(`<span class="virtual-try-on-spinner"${_scopeId}></span>`);
										else _push(`<!---->`);
										_push(`<p${_scopeId}>${ssrInterpolate(tryOnStatus.value === "uploading" ? "Завантажуємо фото…" : tryOnStatus.value === "processing" ? "Приміряємо прикрасу…" : "Тут з’явиться результат")}</p></div>`);
									}
									_push(`</div>`);
								}
								if (tryOnMessage.value) _push(`<p class="virtual-try-on-error"${_scopeId}>${ssrInterpolate(tryOnMessage.value)}</p>`);
								else _push(`<!---->`);
								if (tryOnPreview.value) {
									_push(`<div class="virtual-try-on-actions"${_scopeId}><label class="virtual-try-on-change"${_scopeId}><input type="file" accept="image/jpeg,image/png,image/webp"${_scopeId}>Інше фото</label>`);
									if (!tryOnResult.value) _push(`<button type="button" class="button"${ssrIncludeBooleanAttr(["uploading", "processing"].includes(tryOnStatus.value)) ? " disabled" : ""}${_scopeId}>Приміряти</button>`);
									else _push(`<button type="button" class="button"${_scopeId}>Спробувати інше фото</button>`);
									_push(`</div>`);
								} else _push(`<!---->`);
								_push(`<p class="virtual-try-on-privacy"${_scopeId}>Завантажуючи фото, ви підтверджуєте право на його використання для цієї примірки. Фото приватне й автоматично видаляється протягом 24 годин. Результат є AI-візуалізацією.</p></section></div>`);
							} else _push(`<!---->`);
							if (sizeGuideOpen.value) _push(`<div class="size-guide-overlay" role="presentation" tabindex="-1" autofocus${_scopeId}><section class="size-guide-modal" role="dialog" aria-modal="true" aria-labelledby="size-guide-title"${_scopeId}><button type="button" class="size-guide-close" aria-label="Закрити"${_scopeId}>×</button><h2 id="size-guide-title"${_scopeId}>${ssrInterpolate(sizeGuideContent.value.title)}</h2><p${_scopeId}>${ssrInterpolate(sizeGuideContent.value.text)}</p><img${ssrRenderAttr("src", sizeGuideContent.value.image)}${ssrRenderAttr("alt", sizeGuideContent.value.alt)} loading="lazy"${_scopeId}></section></div>`);
							else _push(`<!---->`);
						}, "body", false, _parent);
					} else return [
						createVNode("div", { class: "breadcrumbs" }, [
							createVNode(unref(Link), { href: "/" }, {
								default: withCtx(() => [createTextVNode("Головна")]),
								_: 1
							}),
							createTextVNode(" / "),
							createVNode(unref(Link), { href: `/categories/${__props.product.category.parent?.slug || __props.product.category.slug}` }, {
								default: withCtx(() => [createTextVNode(toDisplayString(__props.product.category.parent?.name || __props.product.category.name), 1)]),
								_: 1
							}, 8, ["href"]),
							createTextVNode(" / " + toDisplayString(__props.product.name), 1)
						]),
						createVNode("section", { class: "product-lace" }, [createVNode("div", { class: "product-gallery" }, [
							discountLabel.value ? (openBlock(), createBlock("span", {
								key: 0,
								class: "product-sale-badge"
							}, toDisplayString(discountLabel.value), 1)) : createCommentVNode("", true),
							createVNode("div", {
								ref_key: "gallery",
								ref: gallery,
								class: ["media-carousel", { "is-image-zoomed": zoomScale.value > 1 }],
								onScrollPassive: updateActiveMedia
							}, [(openBlock(true), createBlock(Fragment, null, renderList(carouselMedia.value, (item) => {
								return openBlock(), createBlock("figure", {
									key: item.cloneKey,
									class: { "carousel-clone": item.cloneKey.includes("clone") },
									onTouchstart: ($event) => item.type === "image" && startImageGesture($event, item.cloneKey),
									onTouchmove: ($event) => item.type === "image" && moveImageGesture($event, item.cloneKey),
									onTouchend: ($event) => item.type === "image" && endImageGesture($event),
									onTouchcancel: resetZoom
								}, [item.type === "image" ? (openBlock(), createBlock("img", {
									key: 0,
									src: asset(item.url),
									alt: item.alt || __props.product.name,
									style: imageTransform(item.cloneKey),
									loading: "lazy"
								}, null, 12, ["src", "alt"])) : (openBlock(), createBlock("video", {
									key: 1,
									src: asset(item.url),
									poster: asset(item.poster_url),
									muted: "",
									autoplay: "",
									loop: "",
									playsinline: "",
									disablepictureinpicture: "",
									disableremoteplayback: "",
									tabindex: "-1",
									preload: "auto",
									onContextmenu: withModifiers(() => {}, ["prevent"])
								}, "Ваш браузер не підтримує відео.", 40, [
									"src",
									"poster",
									"onContextmenu"
								]))], 42, [
									"onTouchstart",
									"onTouchmove",
									"onTouchend"
								]);
							}), 128))], 34),
							media.value.length > 1 ? (openBlock(), createBlock(Fragment, { key: 1 }, [
								createVNode("button", {
									class: "gallery-arrow gallery-prev",
									"aria-label": "Попереднє медіа",
									onClick: ($event) => goToMedia(activeMedia.value - 1)
								}, "←", 8, ["onClick"]),
								createVNode("button", {
									class: "gallery-arrow gallery-next",
									"aria-label": "Наступне медіа",
									onClick: ($event) => goToMedia(activeMedia.value + 1)
								}, "→", 8, ["onClick"]),
								createVNode("div", { class: "gallery-dots" }, [(openBlock(true), createBlock(Fragment, null, renderList(media.value, (_, index) => {
									return openBlock(), createBlock("button", {
										key: index,
										class: { active: activeMedia.value === index },
										"aria-label": `Медіа ${index + 1}`,
										onClick: ($event) => goToMedia(index)
									}, null, 10, ["aria-label", "onClick"]);
								}), 128))])
							], 64)) : createCommentVNode("", true)
						]), createVNode("aside", { class: ["buy-panel", { "buy-panel--single-standard": !showVariantSelector.value }] }, [
							createVNode("button", {
								class: ["product-favorite", { active: isFavorite.value }],
								"aria-label": isFavorite.value ? "Видалити з обраного" : "Додати в обране",
								onClick: ($event) => toggleFavorite()
							}, [(openBlock(), createBlock("svg", { viewBox: "0 0 24 24" }, [createVNode("path", { d: "M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z" })]))], 10, ["aria-label", "onClick"]),
							createVNode("h1", null, toDisplayString(__props.product.name), 1),
							createVNode("p", { class: "sku" }, [createTextVNode("Артикул " + toDisplayString(productSku.value) + " · ", 1), createVNode("span", { class: "in-stock" }, "В наявності")]),
							createVNode("p", { class: ["price", { "product-sale-price": compareAtPrice.value }] }, [compareAtPrice.value ? (openBlock(), createBlock("del", { key: 0 }, toDisplayString((compareAtPrice.value / 100).toLocaleString("uk-UA")) + " ₴", 1)) : createCommentVNode("", true), createVNode("span", null, toDisplayString((currentPrice.value / 100).toLocaleString("uk-UA")) + " ₴", 1)], 2),
							createVNode("div", { class: "installment-box" }, [
								createVNode("span", null, [
									createTextVNode("від "),
									createVNode("b", null, toDisplayString((installmentPrice.value / 100).toLocaleString("uk-UA")) + " ₴", 1),
									createTextVNode(" / міс")
								]),
								withDirectives(createVNode("select", {
									"onUpdate:modelValue": ($event) => installmentCount.value = $event,
									"aria-label": "Кількість платежів"
								}, [createVNode("option", { value: 3 }, "3 платежі"), createVNode("option", { value: 4 }, "4 платежі")], 8, ["onUpdate:modelValue"]), [[
									vModelSelect,
									installmentCount.value,
									void 0,
									{ number: true }
								]]),
								createVNode("div", {
									class: "installment-banks",
									"aria-label": "Доступні банки"
								}, [createVNode("img", {
									src: monoInstallmentsIcon,
									alt: "monobank — Покупка частинами"
								}), createVNode("img", {
									src: privatInstallmentsIcon,
									alt: "ПриватБанк — Оплата частинами"
								})])
							]),
							showSizeGuide.value ? (openBlock(), createBlock("div", {
								key: 0,
								class: "product-size-heading"
							}, [createVNode("p", { class: "product-size-label" }, toDisplayString(sizeGuideLabel.value), 1), createVNode("button", {
								type: "button",
								class: "product-size-guide",
								onClick: ($event) => sizeGuideOpen.value = true
							}, "Як визначити розмір", 8, ["onClick"])])) : createCommentVNode("", true),
							showVariantSelector.value ? (openBlock(), createBlock("span", {
								key: 1,
								class: "visually-hidden"
							}, "Оберіть розмір")) : createCommentVNode("", true),
							showVariantSelector.value ? (openBlock(), createBlock("div", {
								key: 2,
								class: "product-size-options"
							}, [createVNode("div", { class: "variant-pills variant-pills--round" }, [(openBlock(true), createBlock(Fragment, null, renderList(primaryVariants.value, (v) => {
								return openBlock(), createBlock("button", {
									key: v.id,
									class: { active: selected.value === v.id },
									onClick: ($event) => selected.value = v.id
								}, toDisplayString(v.name), 11, ["onClick"]);
							}), 128))])])) : createCommentVNode("", true),
							requiresLetterChoice.value ? (openBlock(), createBlock("div", {
								key: 3,
								class: "product-letter-options"
							}, [createVNode("p", { class: "product-letter-label" }, "Виберіть літеру:"), createVNode("div", { class: "variant-pills variant-pills--round" }, [(openBlock(true), createBlock(Fragment, null, renderList(letterVariants.value, (v) => {
								return openBlock(), createBlock("button", {
									key: v.id,
									class: { active: selectedLetter.value === v.name },
									onClick: ($event) => selectedLetter.value = v.name
								}, toDisplayString(v.name), 11, ["onClick"]);
							}), 128))])])) : createCommentVNode("", true),
							createVNode("button", {
								ref_key: "buyButton",
								ref: buyButton,
								class: "button buy",
								onClick: add,
								disabled: unref(form).processing || !selected.value || requiresLetterChoice.value && !selectedLetter.value
							}, "Оформити замовлення", 8, ["disabled"]),
							tryOnEnabled.value ? (openBlock(), createBlock("button", {
								key: 4,
								type: "button",
								class: "virtual-try-on-trigger",
								onClick: ($event) => tryOnOpen.value = true
							}, [createVNode("span", null, "✦"), createTextVNode(" " + toDisplayString(tryOnTitle.value) + " на своєму фото ", 1)], 8, ["onClick"])) : createCommentVNode("", true),
							createVNode("div", { class: "product-benefits" }, [
								createVNode("span", { class: "benefit-package" }, [createVNode("b", null, "Подарункове пакування"), createVNode("small", null, "Безкоштовно")]),
								createVNode("span", { class: "benefit-delivery" }, [createVNode("b", null, "Швидка доставка"), createVNode("small", null, "Відправлення 1–2 дні")]),
								createVNode("span", { class: "benefit-warranty" }, [createVNode("b", null, "Гарантія 1 місяць"), createVNode("small", null, "На всі вироби")])
							]),
							__props.bundleProducts.length ? (openBlock(), createBlock("section", {
								key: 5,
								class: "bundle-box",
								"aria-labelledby": "bundle-title"
							}, [createVNode("div", { class: "bundle-heading" }, [createVNode("div", null, [createVNode("h2", { id: "bundle-title" }, "Разом дешевше"), createVNode("p", null, "Купуй комплектом та отримай знижку")]), createVNode("span", null, "-" + toDisplayString(bundleDiscount.value) + "%", 1)]), createVNode("div", { class: "bundle-content" }, [createVNode("div", { class: "bundle-products" }, [(openBlock(true), createBlock(Fragment, null, renderList(bundleItems.value, (item, index) => {
								return openBlock(), createBlock(Fragment, { key: item.id }, [createVNode("article", null, [
									createVNode("img", {
										src: item.id === __props.product.id ? asset(media.value.find((entry) => entry.type === "image")?.url || __props.product.image_url) : relatedImage(item),
										alt: item.name
									}, null, 8, ["src", "alt"]),
									createVNode("p", null, toDisplayString(item.name), 1),
									createVNode("b", null, toDisplayString(((item.id === __props.product.id ? currentPrice.value : relatedPrice(item)) / 100).toLocaleString("uk-UA")) + " ₴", 1)
								]), index < bundleItems.value.length - 1 ? (openBlock(), createBlock("span", {
									key: 0,
									class: "bundle-plus"
								}, "+")) : createCommentVNode("", true)], 64);
							}), 128))]), createVNode("div", { class: "bundle-summary" }, [createVNode("div", null, [
								createVNode("del", null, toDisplayString((bundleOriginalTotal.value / 100).toLocaleString("uk-UA")) + " ₴", 1),
								createVNode("small", null, "Вигода " + toDisplayString((bundleSaving.value / 100).toLocaleString("uk-UA")) + " ₴", 1),
								createVNode("strong", null, toDisplayString((bundleTotal.value / 100).toLocaleString("uk-UA")) + " ₴", 1)
							]), createVNode("button", {
								type: "button",
								onClick: addBundle
							}, "Замовити комплект")])])])) : createCommentVNode("", true),
							__props.recommendedProducts.length ? (openBlock(), createBlock("section", {
								key: 6,
								class: "complete-look",
								"aria-labelledby": "complete-look-title"
							}, [createVNode("h2", { id: "complete-look-title" }, "Доповнити образ"), createVNode("div", { class: "complete-look-grid" }, [(openBlock(true), createBlock(Fragment, null, renderList(__props.recommendedProducts, (item) => {
								return openBlock(), createBlock("article", {
									key: item.id,
									class: "complete-look-card"
								}, [
									createVNode("div", { class: "complete-look-image" }, [createVNode(unref(Link), { href: `/products/${item.slug}` }, {
										default: withCtx(() => [createVNode("img", {
											src: relatedImage(item),
											alt: item.name,
											loading: "lazy"
										}, null, 8, ["src", "alt"])]),
										_: 2
									}, 1032, ["href"]), createVNode("button", {
										type: "button",
										class: { active: favorites.value.includes(item.id) },
										"aria-label": favorites.value.includes(item.id) ? "Видалити з обраного" : "Додати в обране",
										onClick: ($event) => toggleFavorite(item.id)
									}, [(openBlock(), createBlock("svg", { viewBox: "0 0 24 24" }, [createVNode("path", { d: "M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z" })]))], 10, ["aria-label", "onClick"])]),
									createVNode(unref(Link), {
										href: `/products/${item.slug}`,
										class: "complete-look-name"
									}, {
										default: withCtx(() => [createTextVNode(toDisplayString(item.name), 1)]),
										_: 2
									}, 1032, ["href"]),
									createVNode("div", { class: "complete-look-meta" }, [createVNode("p", null, toDisplayString((relatedPrice(item) / 100).toLocaleString("uk-UA")) + " ₴", 1), createVNode("button", {
										type: "button",
										class: "complete-look-add",
										disabled: !relatedVariant(item),
										"aria-label": "Додати в кошик",
										onClick: ($event) => addRelated(item)
									}, [(openBlock(), createBlock("svg", {
										viewBox: "0 0 24 24",
										"aria-hidden": "true"
									}, [createVNode("path", { d: "M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.3 8H6.1M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" })])), createVNode("span", { "aria-hidden": "true" }, "+")], 8, ["disabled", "onClick"])])
								]);
							}), 128))])])) : createCommentVNode("", true),
							createVNode("details", { open: "" }, [createVNode("summary", null, toDisplayString(productCardSetting.value.characteristics_title), 1), createVNode("dl", null, [
								(openBlock(true), createBlock(Fragment, null, renderList(__props.product.characteristics, (value, key) => {
									return openBlock(), createBlock(Fragment, null, [createVNode("dt", null, toDisplayString(key), 1), createVNode("dd", null, toDisplayString(value), 1)], 64);
								}), 256)),
								createVNode("dt", null, "Матеріал"),
								createVNode("dd", null, toDisplayString(__props.product.material), 1)
							])]),
							createVNode("details", null, [createVNode("summary", null, toDisplayString(productCardSetting.value.description_title), 1), createVNode("p", null, toDisplayString(__props.product.description), 1)]),
							createVNode("details", null, [
								createVNode("summary", null, toDisplayString(productCardSetting.value.packaging_title), 1),
								createVNode("p", null, toDisplayString(__props.product.packaging_text), 1),
								createVNode("img", {
									class: "packaging-image",
									src: "/images/product/lamari-packaging.webp",
									alt: "Подарункова брендована упаковка Lamari",
									loading: "lazy"
								})
							]),
							createVNode("details", null, [createVNode("summary", null, toDisplayString(productCardSetting.value.care_title), 1), createVNode("p", null, toDisplayString(careText.value), 1)]),
							createVNode("details", null, [createVNode("summary", null, toDisplayString(productCardSetting.value.delivery_payment_title), 1), (openBlock(true), createBlock(Fragment, null, renderList(deliveryPaymentText.value, (paragraph) => {
								return openBlock(), createBlock("p", { key: paragraph }, toDisplayString(paragraph), 1);
							}), 128))]),
							(openBlock(true), createBlock(Fragment, null, renderList(productFaqs.value, (faq) => {
								return openBlock(), createBlock("details", {
									key: faq.question,
									class: "product-faq"
								}, [createVNode("summary", null, toDisplayString(faq.question), 1), createVNode("p", null, toDisplayString(faq.answer), 1)]);
							}), 128))
						], 2)]),
						showStickyBuy.value ? (openBlock(), createBlock("div", {
							key: 0,
							class: "sticky-buy-bar"
						}, [createVNode("strong", { class: "sticky-product-price" }, [compareAtPrice.value ? (openBlock(), createBlock("del", { key: 0 }, toDisplayString((compareAtPrice.value / 100).toLocaleString("uk-UA")) + " ₴", 1)) : createCommentVNode("", true), createVNode("span", null, toDisplayString((currentPrice.value / 100).toLocaleString("uk-UA")) + " ₴", 1)]), createVNode("button", {
							class: "button",
							onClick: add,
							disabled: unref(form).processing || !selected.value
						}, "Додати в кошик", 8, ["disabled"])])) : createCommentVNode("", true),
						(openBlock(), createBlock(Teleport, { to: "body" }, [tryOnOpen.value ? (openBlock(), createBlock("div", {
							key: 0,
							class: "virtual-try-on-overlay",
							role: "presentation",
							onClick: withModifiers(($event) => tryOnOpen.value = false, ["self"]),
							onKeydown: withKeys(($event) => tryOnOpen.value = false, ["esc"])
						}, [createVNode("section", {
							class: "virtual-try-on-modal",
							role: "dialog",
							"aria-modal": "true",
							"aria-labelledby": "virtual-try-on-title"
						}, [
							createVNode("button", {
								type: "button",
								class: "virtual-try-on-close",
								"aria-label": "Закрити",
								onClick: ($event) => tryOnOpen.value = false
							}, "×", 8, ["onClick"]),
							createVNode("h2", { id: "virtual-try-on-title" }, toDisplayString(tryOnTitle.value), 1),
							createVNode("p", { class: "virtual-try-on-lead" }, toDisplayString(tryOnLead.value), 1),
							!tryOnPreview.value ? (openBlock(), createBlock("label", {
								key: 0,
								class: "virtual-try-on-upload"
							}, [
								createVNode("input", {
									type: "file",
									accept: "image/jpeg,image/png,image/webp",
									onChange: selectTryOnPhoto
								}, null, 32),
								createVNode("strong", null, "Завантажити фото"),
								createVNode("span", null, "JPG, PNG або WebP, до 8 МБ")
							])) : (openBlock(), createBlock("div", {
								key: 1,
								class: "virtual-try-on-compare"
							}, [createVNode("figure", null, [createVNode("img", {
								src: tryOnPreview.value,
								alt: "Ваше фото до примірки"
							}, null, 8, ["src"]), createVNode("figcaption", null, "Ваше фото")]), tryOnResult.value ? (openBlock(), createBlock("figure", { key: 0 }, [createVNode("img", {
								src: tryOnResult.value,
								alt: `${__props.product.name} на вашому фото`
							}, null, 8, ["src", "alt"]), createVNode("figcaption", null, "Результат примірки")])) : (openBlock(), createBlock("div", {
								key: 1,
								class: ["virtual-try-on-result-placeholder", { processing: ["uploading", "processing"].includes(tryOnStatus.value) }]
							}, [["uploading", "processing"].includes(tryOnStatus.value) ? (openBlock(), createBlock("span", {
								key: 0,
								class: "virtual-try-on-spinner"
							})) : createCommentVNode("", true), createVNode("p", null, toDisplayString(tryOnStatus.value === "uploading" ? "Завантажуємо фото…" : tryOnStatus.value === "processing" ? "Приміряємо прикрасу…" : "Тут з’явиться результат"), 1)], 2))])),
							tryOnMessage.value ? (openBlock(), createBlock("p", {
								key: 2,
								class: "virtual-try-on-error"
							}, toDisplayString(tryOnMessage.value), 1)) : createCommentVNode("", true),
							tryOnPreview.value ? (openBlock(), createBlock("div", {
								key: 3,
								class: "virtual-try-on-actions"
							}, [createVNode("label", { class: "virtual-try-on-change" }, [createVNode("input", {
								type: "file",
								accept: "image/jpeg,image/png,image/webp",
								onChange: selectTryOnPhoto
							}, null, 32), createTextVNode("Інше фото")]), !tryOnResult.value ? (openBlock(), createBlock("button", {
								key: 0,
								type: "button",
								class: "button",
								disabled: ["uploading", "processing"].includes(tryOnStatus.value),
								onClick: generateTryOn
							}, "Приміряти", 8, ["disabled"])) : (openBlock(), createBlock("button", {
								key: 1,
								type: "button",
								class: "button",
								onClick: resetTryOn
							}, "Спробувати інше фото"))])) : createCommentVNode("", true),
							createVNode("p", { class: "virtual-try-on-privacy" }, "Завантажуючи фото, ви підтверджуєте право на його використання для цієї примірки. Фото приватне й автоматично видаляється протягом 24 годин. Результат є AI-візуалізацією.")
						])], 40, ["onClick", "onKeydown"])) : createCommentVNode("", true), sizeGuideOpen.value ? (openBlock(), createBlock("div", {
							key: 1,
							class: "size-guide-overlay",
							role: "presentation",
							tabindex: "-1",
							autofocus: "",
							onClick: withModifiers(($event) => sizeGuideOpen.value = false, ["self"]),
							onKeydown: withKeys(($event) => sizeGuideOpen.value = false, ["esc"])
						}, [createVNode("section", {
							class: "size-guide-modal",
							role: "dialog",
							"aria-modal": "true",
							"aria-labelledby": "size-guide-title"
						}, [
							createVNode("button", {
								type: "button",
								class: "size-guide-close",
								"aria-label": "Закрити",
								onClick: ($event) => sizeGuideOpen.value = false
							}, "×", 8, ["onClick"]),
							createVNode("h2", { id: "size-guide-title" }, toDisplayString(sizeGuideContent.value.title), 1),
							createVNode("p", null, toDisplayString(sizeGuideContent.value.text), 1),
							createVNode("img", {
								src: sizeGuideContent.value.image,
								alt: sizeGuideContent.value.alt,
								loading: "lazy"
							}, null, 8, ["src", "alt"])
						])], 40, ["onClick", "onKeydown"])) : createCommentVNode("", true)]))
					];
				}),
				_: 1
			}, _parent));
			_push(`<!--]-->`);
		};
	}
});
//#endregion
//#region resources/js/Pages/Product.vue
var _sfc_setup = Product_vue_vue_type_script_setup_true_lang_default.setup;
Product_vue_vue_type_script_setup_true_lang_default.setup = (props, ctx) => {
	const ssrContext = useSSRContext();
	(ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/Pages/Product.vue");
	return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
var Product_default = Product_vue_vue_type_script_setup_true_lang_default;
//#endregion
export { Product_default as default };
