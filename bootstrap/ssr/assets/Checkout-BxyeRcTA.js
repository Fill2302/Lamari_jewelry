import { t as StoreLayout_default } from "./StoreLayout-Wb-sXCqW.js";
import { Fragment, computed, createBlock, createCommentVNode, createTextVNode, createVNode, defineComponent, openBlock, ref, renderList, toDisplayString, unref, useSSRContext, vModelRadio, vModelText, watch, withCtx, withDirectives, withModifiers } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { ssrIncludeBooleanAttr, ssrInterpolate, ssrLooseEqual, ssrRenderAttr, ssrRenderClass, ssrRenderComponent, ssrRenderList } from "vue/server-renderer";
//#region resources/js/Pages/Checkout.vue?vue&type=script&setup=true&lang.ts
var phoneError = "Введіть повний номер у форматі +38 0XX XXX XX XX";
var Checkout_vue_vue_type_script_setup_true_lang_default = /*@__PURE__*/ defineComponent({
	__name: "Checkout",
	__ssrInlineRender: true,
	props: {
		items: {},
		total: {},
		promo: {},
		amountDue: {}
	},
	setup(__props) {
		const props = __props;
		const discountTotal = computed(() => props.items.reduce((sum, item) => sum + (item.discount_total || 0), 0));
		const promoOpen = ref(Boolean(props.promo));
		const promoForm = useForm({ code: props.promo?.code || "" });
		function applyPromo() {
			promoForm.code = promoForm.code.trim();
			promoForm.post("/checkout/promo-code", {
				preserveScroll: true,
				onSuccess: () => {
					promoOpen.value = true;
				}
			});
		}
		const editingOrder = ref(false);
		const asset = (url) => !url ? "" : url.startsWith("http") ? url : `/storage/${url}`;
		const itemImage = (item) => asset(item.variant.product.media?.find((media) => media.type === "image")?.url || item.variant.product.image_url);
		const displaySku = (variant) => /^\d+\s*см$/iu.test(variant?.name || "") ? String(variant?.sku || "").replace(/-\d+$/u, "") : String(variant?.sku || "");
		const setQuantity = (item, quantity) => router.put(`/cart/${item.variant.id}`, {
			quantity,
			cart_open: false
		}, { preserveScroll: true });
		const setVariant = (item, variantId) => router.put(`/cart/${item.variant.id}/variant`, { variant_id: variantId }, { preserveScroll: true });
		const removeItem = (item) => router.delete(`/cart/${item.variant.id}`, { preserveScroll: true });
		const itemUnitPrice = (item) => Math.round(item.total / item.quantity);
		const form = useForm({
			first_name: "",
			last_name: "",
			email: "",
			phone: "+38",
			city: "",
			city_ref: "",
			warehouse: "",
			warehouse_ref: "",
			payment_method: "online"
		});
		const quickCities = [
			"Київ",
			"Харків",
			"Одеса",
			"Львів"
		];
		const citySuggestions = ref([]);
		const warehouseSuggestions = ref([]);
		const cityLoading = ref(false);
		const warehouseLoading = ref(false);
		const cityOpen = ref(false);
		const warehouseOpen = ref(false);
		let cityTimer;
		let warehouseTimer;
		async function loadCities(query) {
			if (query.trim().length < 2) {
				citySuggestions.value = [];
				return;
			}
			cityLoading.value = true;
			try {
				const response = await fetch(`/api/delivery/nova-poshta/cities?q=${encodeURIComponent(query.trim())}`);
				const payload = await response.json();
				citySuggestions.value = response.ok ? payload.data : [];
				cityOpen.value = true;
			} finally {
				cityLoading.value = false;
			}
		}
		async function chooseQuickCity(name) {
			await loadCities(name);
			const city = citySuggestions.value.find((item) => item.name === name) || citySuggestions.value[0];
			if (city) chooseCity(city);
		}
		function chooseCity(city) {
			form.city = city.name;
			form.city_ref = city.ref;
			form.warehouse = "";
			form.warehouse_ref = "";
			cityOpen.value = false;
			citySuggestions.value = [];
			form.clearErrors("city", "city_ref");
		}
		function chooseWarehouse(warehouse) {
			form.warehouse = warehouse.name;
			form.warehouse_ref = warehouse.ref;
			warehouseOpen.value = false;
			warehouseSuggestions.value = [];
			form.clearErrors("warehouse", "warehouse_ref");
		}
		watch(() => form.city, (value) => {
			if (form.city_ref) return;
			clearTimeout(cityTimer);
			cityTimer = setTimeout(() => loadCities(value), 300);
		});
		watch(() => form.warehouse, (value) => {
			if (!form.city_ref || form.warehouse_ref) return;
			clearTimeout(warehouseTimer);
			warehouseTimer = setTimeout(async () => {
				warehouseLoading.value = true;
				try {
					const params = new URLSearchParams({
						city_ref: form.city_ref,
						q: value.trim()
					});
					const response = await fetch(`/api/delivery/nova-poshta/warehouses?${params}`);
					const payload = await response.json();
					warehouseSuggestions.value = response.ok ? payload.data : [];
					warehouseOpen.value = true;
				} finally {
					warehouseLoading.value = false;
				}
			}, 300);
		});
		function onCityInput() {
			form.city_ref = "";
			form.warehouse = "";
			form.warehouse_ref = "";
			form.clearErrors("city", "city_ref");
		}
		function onWarehouseInput() {
			form.warehouse_ref = "";
			form.clearErrors("warehouse", "warehouse_ref");
		}
		function formatPhone(value) {
			let digits = value.replace(/\D/g, "");
			if (digits.startsWith("38")) digits = digits.slice(2);
			const local = digits.slice(0, 10);
			const groups = [
				local.slice(0, 3),
				local.slice(3, 6),
				local.slice(6, 8),
				local.slice(8, 10)
			].filter(Boolean);
			return `+38${groups.length ? ` ${groups.join(" ")}` : ""}`;
		}
		function onPhoneInput(event) {
			form.phone = formatPhone(event.target.value);
			form.clearErrors("phone");
		}
		function submit() {
			form.phone = formatPhone(form.phone);
			if (!/^\+38 0\d{2} \d{3} \d{2} \d{2}$/.test(form.phone)) {
				form.setError("phone", phoneError);
				return;
			}
			if (!form.city_ref) {
				form.setError("city", "Оберіть місто зі списку Нової пошти.");
				return;
			}
			if (!form.warehouse_ref) {
				form.setError("warehouse", "Оберіть відділення або поштомат зі списку.");
				return;
			}
			form.post("/checkout");
		}
		return (_ctx, _push, _parent, _attrs) => {
			_push(`<!--[-->`);
			_push(ssrRenderComponent(unref(Head), { title: "Оформлення замовлення" }, null, _parent));
			_push(ssrRenderComponent(StoreLayout_default, null, {
				default: withCtx((_, _push, _parent, _scopeId) => {
					if (_push) {
						_push(`<section class="checkout-page"${_scopeId}><header class="checkout-heading"${_scopeId}><p class="eyebrow"${_scopeId}>ВАШЕ ЗАМОВЛЕННЯ</p><h1${_scopeId}>Оформлення замовлення</h1></header><section class="checkout-order" aria-labelledby="checkout-order-title"${_scopeId}><div class="checkout-order-head"${_scopeId}><h2 id="checkout-order-title"${_scopeId}>Замовлення</h2><button type="button" class="checkout-edit"${ssrRenderAttr("aria-expanded", editingOrder.value)}${_scopeId}><span aria-hidden="true"${_scopeId}>✎</span>${ssrInterpolate(editingOrder.value ? "Готово" : "Редагувати")}</button></div>`);
						if (!__props.items.length) {
							_push(`<div class="checkout-order-empty"${_scopeId}> Ваш кошик порожній. `);
							_push(ssrRenderComponent(unref(Link), { href: "/" }, {
								default: withCtx((_, _push, _parent, _scopeId) => {
									if (_push) _push(`Перейти до каталогу`);
									else return [createTextVNode("Перейти до каталогу")];
								}),
								_: 1
							}, _parent, _scopeId));
							_push(`</div>`);
						} else _push(`<!---->`);
						_push(`<!--[-->`);
						ssrRenderList(__props.items, (item) => {
							_push(`<article class="checkout-order-item"${_scopeId}><img${ssrRenderAttr("src", itemImage(item))}${ssrRenderAttr("alt", item.variant.product.name)}${_scopeId}><div class="checkout-order-info"${_scopeId}>`);
							_push(ssrRenderComponent(unref(Link), { href: `/products/${item.variant.product.slug}` }, {
								default: withCtx((_, _push, _parent, _scopeId) => {
									if (_push) _push(`${ssrInterpolate(item.variant.product.name)}`);
									else return [createTextVNode(toDisplayString(item.variant.product.name), 1)];
								}),
								_: 2
							}, _parent, _scopeId));
							if (editingOrder.value && item.variant.product.variants.length > 1) {
								_push(`<label class="checkout-order-size"${_scopeId}> Розмір <select${ssrRenderAttr("value", item.variant.id)}${_scopeId}><!--[-->`);
								ssrRenderList(item.variant.product.variants, (variant) => {
									_push(`<option${ssrRenderAttr("value", variant.id)}${ssrIncludeBooleanAttr(!variant.is_active || variant.stock_on_hand <= variant.stock_reserved) ? " disabled" : ""}${_scopeId}>${ssrInterpolate(variant.name)}</option>`);
								});
								_push(`<!--]--></select></label>`);
							} else if (item.variant.name) _push(`<p${_scopeId}>Розмір: ${ssrInterpolate(item.variant.name)}</p>`);
							else _push(`<!---->`);
							_push(`<small${_scopeId}>Арт. ${ssrInterpolate(displaySku(item.variant))}</small></div><div class="checkout-order-meta"${_scopeId}><b${_scopeId}>${ssrInterpolate((itemUnitPrice(item) / 100).toLocaleString("uk-UA"))} грн.</b>`);
							if (editingOrder.value) _push(`<div class="checkout-order-qty" aria-label="Кількість"${_scopeId}><button type="button" aria-label="Зменшити кількість"${_scopeId}>−</button><span${_scopeId}>${ssrInterpolate(item.quantity)}</span><button type="button" aria-label="Збільшити кількість"${ssrIncludeBooleanAttr(item.quantity >= item.variant.stock_on_hand - item.variant.stock_reserved) ? " disabled" : ""}${_scopeId}>+</button></div>`);
							else _push(`<span${_scopeId}>${ssrInterpolate(item.quantity)} шт.</span>`);
							if (editingOrder.value) _push(`<button type="button" class="checkout-order-remove"${_scopeId}>Видалити</button>`);
							else _push(`<!---->`);
							_push(`</div></article>`);
						});
						_push(`<!--]-->`);
						if (__props.items.length) _push(`<div class="checkout-order-total"${_scopeId}><span${_scopeId}>До сплати:</span><b${_scopeId}>${ssrInterpolate((__props.amountDue / 100).toLocaleString("uk-UA"))} грн</b></div>`);
						else _push(`<!---->`);
						_push(`</section><form class="checkout"${_scopeId}><div class="checkout-fields"${_scopeId}><label${_scopeId}> Ім’я <input${ssrRenderAttr("value", unref(form).first_name)} autocomplete="given-name" required${_scopeId}>`);
						if (unref(form).errors.first_name) _push(`<small${_scopeId}>${ssrInterpolate(unref(form).errors.first_name)}</small>`);
						else _push(`<!---->`);
						_push(`</label><label${_scopeId}> Прізвище <input${ssrRenderAttr("value", unref(form).last_name)} autocomplete="family-name" required${_scopeId}>`);
						if (unref(form).errors.last_name) _push(`<small${_scopeId}>${ssrInterpolate(unref(form).errors.last_name)}</small>`);
						else _push(`<!---->`);
						_push(`</label><label${_scopeId}> Номер телефону <input${ssrRenderAttr("value", unref(form).phone)} class="${ssrRenderClass({ "is-invalid": unref(form).errors.phone })}" type="tel" inputmode="numeric" autocomplete="tel" maxlength="17" aria-describedby="phone-error"${ssrRenderAttr("aria-invalid", Boolean(unref(form).errors.phone))} required${_scopeId}>`);
						if (unref(form).errors.phone) _push(`<small id="phone-error"${_scopeId}>${ssrInterpolate(unref(form).errors.phone)}</small>`);
						else _push(`<!---->`);
						_push(`</label><label${_scopeId}> Email <input${ssrRenderAttr("value", unref(form).email)} type="email" inputmode="email" autocomplete="email" required${_scopeId}>`);
						if (unref(form).errors.email) _push(`<small${_scopeId}>${ssrInterpolate(unref(form).errors.email)}</small>`);
						else _push(`<!---->`);
						_push(`</label><label class="checkout-autocomplete"${_scopeId}> Місто <div class="quick-cities" aria-label="Популярні міста"${_scopeId}><!--[-->`);
						ssrRenderList(quickCities, (city) => {
							_push(`<button type="button"${_scopeId}>${ssrInterpolate(city)}</button>`);
						});
						_push(`<!--]--></div><input${ssrRenderAttr("value", unref(form).city)} autocomplete="off" placeholder="Почніть вводити назву міста" required${_scopeId}>`);
						if (cityLoading.value) _push(`<span class="field-status"${_scopeId}>Шукаємо місто…</span>`);
						else _push(`<!---->`);
						if (cityOpen.value && citySuggestions.value.length) {
							_push(`<ul class="autocomplete-list"${_scopeId}><!--[-->`);
							ssrRenderList(citySuggestions.value, (city) => {
								_push(`<li${_scopeId}><button type="button"${_scopeId}><strong${_scopeId}>${ssrInterpolate(city.name)}</strong><small${_scopeId}>${ssrInterpolate([city.type, city.area && `${city.area} обл.`].filter(Boolean).join(", "))}</small></button></li>`);
							});
							_push(`<!--]--></ul>`);
						} else _push(`<!---->`);
						if (unref(form).errors.city) _push(`<small${_scopeId}>${ssrInterpolate(unref(form).errors.city)}</small>`);
						else _push(`<!---->`);
						_push(`</label><label class="checkout-address checkout-autocomplete"${_scopeId}> Відділення або поштомат Нової пошти <input${ssrRenderAttr("value", unref(form).warehouse)} autocomplete="off"${ssrIncludeBooleanAttr(!unref(form).city_ref) ? " disabled" : ""}${ssrRenderAttr("placeholder", unref(form).city_ref ? "Введіть номер або адресу" : "Спочатку оберіть місто")} required${_scopeId}>`);
						if (warehouseLoading.value) _push(`<span class="field-status"${_scopeId}>Шукаємо відділення…</span>`);
						else _push(`<!---->`);
						if (warehouseOpen.value && warehouseSuggestions.value.length) {
							_push(`<ul class="autocomplete-list"${_scopeId}><!--[-->`);
							ssrRenderList(warehouseSuggestions.value, (warehouse) => {
								_push(`<li${_scopeId}><button type="button"${_scopeId}><strong${_scopeId}>${ssrInterpolate(warehouse.name)}</strong>`);
								if (warehouse.address) _push(`<small${_scopeId}>${ssrInterpolate(warehouse.address)}</small>`);
								else _push(`<!---->`);
								_push(`</button></li>`);
							});
							_push(`<!--]--></ul>`);
						} else _push(`<!---->`);
						if (unref(form).errors.warehouse) _push(`<small${_scopeId}>${ssrInterpolate(unref(form).errors.warehouse)}</small>`);
						else _push(`<!---->`);
						_push(`</label><fieldset class="checkout-payment-methods"${_scopeId}><legend${_scopeId}>Спосіб оплати</legend><label class="${ssrRenderClass({ selected: unref(form).payment_method === "online" })}"${_scopeId}><input${ssrIncludeBooleanAttr(ssrLooseEqual(unref(form).payment_method, "online")) ? " checked" : ""} type="radio" value="online"${_scopeId}><span${_scopeId}><strong${_scopeId}>Онлайн-оплата</strong><small${_scopeId}>Оплата карткою, Apple Pay або Google Pay</small></span></label><label class="${ssrRenderClass({
							selected: unref(form).payment_method === "wayforpay_deposit",
							disabled: __props.amountDue <= 15e3
						})}"${_scopeId}><input${ssrIncludeBooleanAttr(ssrLooseEqual(unref(form).payment_method, "wayforpay_deposit")) ? " checked" : ""} type="radio" value="wayforpay_deposit"${ssrIncludeBooleanAttr(__props.amountDue <= 15e3) ? " disabled" : ""}${_scopeId}><span${_scopeId}><strong${_scopeId}>Передплата 150 грн</strong><small${_scopeId}>150 грн зараз, решта — післяплатою у Новій пошті</small></span></label>`);
						if (unref(form).errors.payment_method) _push(`<small${_scopeId}>${ssrInterpolate(unref(form).errors.payment_method)}</small>`);
						else _push(`<!---->`);
						_push(`</fieldset></div><aside class="checkout-summary"${_scopeId}><h2${_scopeId}>Разом</h2><div class="checkout-summary-row"${_scopeId}><span${_scopeId}>Товарів: ${ssrInterpolate(__props.items.reduce((sum, item) => sum + item.quantity, 0))}</span><b${_scopeId}>${ssrInterpolate((__props.total / 100).toLocaleString("uk-UA"))} ₴</b></div>`);
						if (discountTotal.value) _push(`<div class="checkout-discount-row"${_scopeId}><span${_scopeId}>Ваша знижка</span><b${_scopeId}>− ${ssrInterpolate((discountTotal.value / 100).toLocaleString("uk-UA"))} ₴</b></div>`);
						else _push(`<!---->`);
						_push(`<div class="checkout-promo"${_scopeId}><button type="button" class="checkout-promo-toggle"${ssrRenderAttr("aria-expanded", promoOpen.value)}${_scopeId}><span${_scopeId}>Промокод</span><svg viewBox="0 0 20 20" aria-hidden="true" class="${ssrRenderClass({ open: promoOpen.value })}"${_scopeId}><path d="m5 7.5 5 5 5-5"${_scopeId}></path></svg></button>`);
						if (promoOpen.value) {
							_push(`<form class="checkout-promo-form"${_scopeId}><input${ssrRenderAttr("value", unref(promoForm).code)} aria-label="Промокод" autocomplete="off" placeholder="Введіть промокод"${ssrIncludeBooleanAttr(Boolean(__props.promo)) ? " disabled" : ""}${_scopeId}><button type="submit"${ssrIncludeBooleanAttr(unref(promoForm).processing || Boolean(__props.promo)) ? " disabled" : ""}${_scopeId}>${ssrInterpolate(__props.promo ? "Застосовано" : "Застосувати")}</button>`);
							if (unref(promoForm).errors.code) _push(`<small${_scopeId}>${ssrInterpolate(unref(promoForm).errors.code)}</small>`);
							else if (__props.promo) _push(`<small class="checkout-promo-success"${_scopeId}>Промокод ${ssrInterpolate(__props.promo.code)} активовано</small>`);
							else _push(`<!---->`);
							_push(`</form>`);
						} else _push(`<!---->`);
						_push(`</div>`);
						if (__props.promo) _push(`<div class="checkout-discount-row checkout-promo-discount"${_scopeId}><span${_scopeId}>Знижка за промокодом</span><b${_scopeId}>− ${ssrInterpolate((__props.promo.discount / 100).toLocaleString("uk-UA"))} ₴</b></div>`);
						else _push(`<!---->`);
						_push(`<div class="checkout-amount-due"${_scopeId}><span${_scopeId}>${ssrInterpolate(unref(form).payment_method === "wayforpay_deposit" ? "Передплата зараз" : "До сплати")}</span><b${_scopeId}>${ssrInterpolate(((unref(form).payment_method === "wayforpay_deposit" ? 15e3 : __props.amountDue) / 100).toLocaleString("uk-UA"))} ₴</b></div>`);
						if (unref(form).payment_method === "wayforpay_deposit") _push(`<div class="checkout-summary-row"${_scopeId}><span${_scopeId}>Залишок при отриманні</span><b${_scopeId}>${ssrInterpolate(((__props.amountDue - 15e3) / 100).toLocaleString("uk-UA"))} ₴</b></div>`);
						else _push(`<!---->`);
						_push(`<p${_scopeId}>Вартість доставки буде розрахована під час підтвердження замовлення.</p><button class="button"${ssrIncludeBooleanAttr(unref(form).processing) ? " disabled" : ""}${_scopeId}>${ssrInterpolate(unref(form).processing ? "Оформлюємо…" : "Підтвердити замовлення")}</button></aside></form></section>`);
					} else return [createVNode("section", { class: "checkout-page" }, [
						createVNode("header", { class: "checkout-heading" }, [createVNode("p", { class: "eyebrow" }, "ВАШЕ ЗАМОВЛЕННЯ"), createVNode("h1", null, "Оформлення замовлення")]),
						createVNode("section", {
							class: "checkout-order",
							"aria-labelledby": "checkout-order-title"
						}, [
							createVNode("div", { class: "checkout-order-head" }, [createVNode("h2", { id: "checkout-order-title" }, "Замовлення"), createVNode("button", {
								type: "button",
								class: "checkout-edit",
								"aria-expanded": editingOrder.value,
								onClick: ($event) => editingOrder.value = !editingOrder.value
							}, [createVNode("span", { "aria-hidden": "true" }, "✎"), createTextVNode(toDisplayString(editingOrder.value ? "Готово" : "Редагувати"), 1)], 8, ["aria-expanded", "onClick"])]),
							!__props.items.length ? (openBlock(), createBlock("div", {
								key: 0,
								class: "checkout-order-empty"
							}, [createTextVNode(" Ваш кошик порожній. "), createVNode(unref(Link), { href: "/" }, {
								default: withCtx(() => [createTextVNode("Перейти до каталогу")]),
								_: 1
							})])) : createCommentVNode("", true),
							(openBlock(true), createBlock(Fragment, null, renderList(__props.items, (item) => {
								return openBlock(), createBlock("article", {
									key: item.variant.id,
									class: "checkout-order-item"
								}, [
									createVNode("img", {
										src: itemImage(item),
										alt: item.variant.product.name
									}, null, 8, ["src", "alt"]),
									createVNode("div", { class: "checkout-order-info" }, [
										createVNode(unref(Link), { href: `/products/${item.variant.product.slug}` }, {
											default: withCtx(() => [createTextVNode(toDisplayString(item.variant.product.name), 1)]),
											_: 2
										}, 1032, ["href"]),
										editingOrder.value && item.variant.product.variants.length > 1 ? (openBlock(), createBlock("label", {
											key: 0,
											class: "checkout-order-size"
										}, [createTextVNode(" Розмір "), createVNode("select", {
											value: item.variant.id,
											onChange: ($event) => setVariant(item, Number($event.target.value))
										}, [(openBlock(true), createBlock(Fragment, null, renderList(item.variant.product.variants, (variant) => {
											return openBlock(), createBlock("option", {
												key: variant.id,
												value: variant.id,
												disabled: !variant.is_active || variant.stock_on_hand <= variant.stock_reserved
											}, toDisplayString(variant.name), 9, ["value", "disabled"]);
										}), 128))], 40, ["value", "onChange"])])) : item.variant.name ? (openBlock(), createBlock("p", { key: 1 }, "Розмір: " + toDisplayString(item.variant.name), 1)) : createCommentVNode("", true),
										createVNode("small", null, "Арт. " + toDisplayString(displaySku(item.variant)), 1)
									]),
									createVNode("div", { class: "checkout-order-meta" }, [
										createVNode("b", null, toDisplayString((itemUnitPrice(item) / 100).toLocaleString("uk-UA")) + " грн.", 1),
										editingOrder.value ? (openBlock(), createBlock("div", {
											key: 0,
											class: "checkout-order-qty",
											"aria-label": "Кількість"
										}, [
											createVNode("button", {
												type: "button",
												"aria-label": "Зменшити кількість",
												onClick: ($event) => setQuantity(item, item.quantity - 1)
											}, "−", 8, ["onClick"]),
											createVNode("span", null, toDisplayString(item.quantity), 1),
											createVNode("button", {
												type: "button",
												"aria-label": "Збільшити кількість",
												disabled: item.quantity >= item.variant.stock_on_hand - item.variant.stock_reserved,
												onClick: ($event) => setQuantity(item, item.quantity + 1)
											}, "+", 8, ["disabled", "onClick"])
										])) : (openBlock(), createBlock("span", { key: 1 }, toDisplayString(item.quantity) + " шт.", 1)),
										editingOrder.value ? (openBlock(), createBlock("button", {
											key: 2,
											type: "button",
											class: "checkout-order-remove",
											onClick: ($event) => removeItem(item)
										}, "Видалити", 8, ["onClick"])) : createCommentVNode("", true)
									])
								]);
							}), 128)),
							__props.items.length ? (openBlock(), createBlock("div", {
								key: 1,
								class: "checkout-order-total"
							}, [createVNode("span", null, "До сплати:"), createVNode("b", null, toDisplayString((__props.amountDue / 100).toLocaleString("uk-UA")) + " грн", 1)])) : createCommentVNode("", true)
						]),
						createVNode("form", {
							class: "checkout",
							onSubmit: withModifiers(submit, ["prevent"])
						}, [createVNode("div", { class: "checkout-fields" }, [
							createVNode("label", null, [
								createTextVNode(" Ім’я "),
								withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(form).first_name = $event,
									autocomplete: "given-name",
									required: ""
								}, null, 8, ["onUpdate:modelValue"]), [[vModelText, unref(form).first_name]]),
								unref(form).errors.first_name ? (openBlock(), createBlock("small", { key: 0 }, toDisplayString(unref(form).errors.first_name), 1)) : createCommentVNode("", true)
							]),
							createVNode("label", null, [
								createTextVNode(" Прізвище "),
								withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(form).last_name = $event,
									autocomplete: "family-name",
									required: ""
								}, null, 8, ["onUpdate:modelValue"]), [[vModelText, unref(form).last_name]]),
								unref(form).errors.last_name ? (openBlock(), createBlock("small", { key: 0 }, toDisplayString(unref(form).errors.last_name), 1)) : createCommentVNode("", true)
							]),
							createVNode("label", null, [
								createTextVNode(" Номер телефону "),
								createVNode("input", {
									value: unref(form).phone,
									class: { "is-invalid": unref(form).errors.phone },
									type: "tel",
									inputmode: "numeric",
									autocomplete: "tel",
									maxlength: "17",
									"aria-describedby": "phone-error",
									"aria-invalid": Boolean(unref(form).errors.phone),
									required: "",
									onInput: onPhoneInput,
									onFocus: onPhoneInput
								}, null, 42, ["value", "aria-invalid"]),
								unref(form).errors.phone ? (openBlock(), createBlock("small", {
									key: 0,
									id: "phone-error"
								}, toDisplayString(unref(form).errors.phone), 1)) : createCommentVNode("", true)
							]),
							createVNode("label", null, [
								createTextVNode(" Email "),
								withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(form).email = $event,
									type: "email",
									inputmode: "email",
									autocomplete: "email",
									required: ""
								}, null, 8, ["onUpdate:modelValue"]), [[vModelText, unref(form).email]]),
								unref(form).errors.email ? (openBlock(), createBlock("small", { key: 0 }, toDisplayString(unref(form).errors.email), 1)) : createCommentVNode("", true)
							]),
							createVNode("label", { class: "checkout-autocomplete" }, [
								createTextVNode(" Місто "),
								createVNode("div", {
									class: "quick-cities",
									"aria-label": "Популярні міста"
								}, [(openBlock(), createBlock(Fragment, null, renderList(quickCities, (city) => {
									return createVNode("button", {
										key: city,
										type: "button",
										onClick: ($event) => chooseQuickCity(city)
									}, toDisplayString(city), 9, ["onClick"]);
								}), 64))]),
								withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(form).city = $event,
									autocomplete: "off",
									placeholder: "Почніть вводити назву міста",
									required: "",
									onInput: onCityInput,
									onFocus: ($event) => cityOpen.value = citySuggestions.value.length > 0
								}, null, 40, ["onUpdate:modelValue", "onFocus"]), [[vModelText, unref(form).city]]),
								cityLoading.value ? (openBlock(), createBlock("span", {
									key: 0,
									class: "field-status"
								}, "Шукаємо місто…")) : createCommentVNode("", true),
								cityOpen.value && citySuggestions.value.length ? (openBlock(), createBlock("ul", {
									key: 1,
									class: "autocomplete-list"
								}, [(openBlock(true), createBlock(Fragment, null, renderList(citySuggestions.value, (city) => {
									return openBlock(), createBlock("li", { key: city.ref }, [createVNode("button", {
										type: "button",
										onClick: ($event) => chooseCity(city)
									}, [createVNode("strong", null, toDisplayString(city.name), 1), createVNode("small", null, toDisplayString([city.type, city.area && `${city.area} обл.`].filter(Boolean).join(", ")), 1)], 8, ["onClick"])]);
								}), 128))])) : createCommentVNode("", true),
								unref(form).errors.city ? (openBlock(), createBlock("small", { key: 2 }, toDisplayString(unref(form).errors.city), 1)) : createCommentVNode("", true)
							]),
							createVNode("label", { class: "checkout-address checkout-autocomplete" }, [
								createTextVNode(" Відділення або поштомат Нової пошти "),
								withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(form).warehouse = $event,
									autocomplete: "off",
									disabled: !unref(form).city_ref,
									placeholder: unref(form).city_ref ? "Введіть номер або адресу" : "Спочатку оберіть місто",
									required: "",
									onInput: onWarehouseInput,
									onFocus: ($event) => warehouseOpen.value = warehouseSuggestions.value.length > 0
								}, null, 40, [
									"onUpdate:modelValue",
									"disabled",
									"placeholder",
									"onFocus"
								]), [[vModelText, unref(form).warehouse]]),
								warehouseLoading.value ? (openBlock(), createBlock("span", {
									key: 0,
									class: "field-status"
								}, "Шукаємо відділення…")) : createCommentVNode("", true),
								warehouseOpen.value && warehouseSuggestions.value.length ? (openBlock(), createBlock("ul", {
									key: 1,
									class: "autocomplete-list"
								}, [(openBlock(true), createBlock(Fragment, null, renderList(warehouseSuggestions.value, (warehouse) => {
									return openBlock(), createBlock("li", { key: warehouse.ref }, [createVNode("button", {
										type: "button",
										onClick: ($event) => chooseWarehouse(warehouse)
									}, [createVNode("strong", null, toDisplayString(warehouse.name), 1), warehouse.address ? (openBlock(), createBlock("small", { key: 0 }, toDisplayString(warehouse.address), 1)) : createCommentVNode("", true)], 8, ["onClick"])]);
								}), 128))])) : createCommentVNode("", true),
								unref(form).errors.warehouse ? (openBlock(), createBlock("small", { key: 2 }, toDisplayString(unref(form).errors.warehouse), 1)) : createCommentVNode("", true)
							]),
							createVNode("fieldset", { class: "checkout-payment-methods" }, [
								createVNode("legend", null, "Спосіб оплати"),
								createVNode("label", { class: { selected: unref(form).payment_method === "online" } }, [withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(form).payment_method = $event,
									type: "radio",
									value: "online"
								}, null, 8, ["onUpdate:modelValue"]), [[vModelRadio, unref(form).payment_method]]), createVNode("span", null, [createVNode("strong", null, "Онлайн-оплата"), createVNode("small", null, "Оплата карткою, Apple Pay або Google Pay")])], 2),
								createVNode("label", { class: {
									selected: unref(form).payment_method === "wayforpay_deposit",
									disabled: __props.amountDue <= 15e3
								} }, [withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(form).payment_method = $event,
									type: "radio",
									value: "wayforpay_deposit",
									disabled: __props.amountDue <= 15e3
								}, null, 8, ["onUpdate:modelValue", "disabled"]), [[vModelRadio, unref(form).payment_method]]), createVNode("span", null, [createVNode("strong", null, "Передплата 150 грн"), createVNode("small", null, "150 грн зараз, решта — післяплатою у Новій пошті")])], 2),
								unref(form).errors.payment_method ? (openBlock(), createBlock("small", { key: 0 }, toDisplayString(unref(form).errors.payment_method), 1)) : createCommentVNode("", true)
							])
						]), createVNode("aside", { class: "checkout-summary" }, [
							createVNode("h2", null, "Разом"),
							createVNode("div", { class: "checkout-summary-row" }, [createVNode("span", null, "Товарів: " + toDisplayString(__props.items.reduce((sum, item) => sum + item.quantity, 0)), 1), createVNode("b", null, toDisplayString((__props.total / 100).toLocaleString("uk-UA")) + " ₴", 1)]),
							discountTotal.value ? (openBlock(), createBlock("div", {
								key: 0,
								class: "checkout-discount-row"
							}, [createVNode("span", null, "Ваша знижка"), createVNode("b", null, "− " + toDisplayString((discountTotal.value / 100).toLocaleString("uk-UA")) + " ₴", 1)])) : createCommentVNode("", true),
							createVNode("div", { class: "checkout-promo" }, [createVNode("button", {
								type: "button",
								class: "checkout-promo-toggle",
								"aria-expanded": promoOpen.value,
								onClick: ($event) => promoOpen.value = !promoOpen.value
							}, [createVNode("span", null, "Промокод"), (openBlock(), createBlock("svg", {
								viewBox: "0 0 20 20",
								"aria-hidden": "true",
								class: { open: promoOpen.value }
							}, [createVNode("path", { d: "m5 7.5 5 5 5-5" })], 2))], 8, ["aria-expanded", "onClick"]), promoOpen.value ? (openBlock(), createBlock("form", {
								key: 0,
								class: "checkout-promo-form",
								onSubmit: withModifiers(applyPromo, ["prevent"])
							}, [
								withDirectives(createVNode("input", {
									"onUpdate:modelValue": ($event) => unref(promoForm).code = $event,
									"aria-label": "Промокод",
									autocomplete: "off",
									placeholder: "Введіть промокод",
									disabled: Boolean(__props.promo)
								}, null, 8, ["onUpdate:modelValue", "disabled"]), [[vModelText, unref(promoForm).code]]),
								createVNode("button", {
									type: "submit",
									disabled: unref(promoForm).processing || Boolean(__props.promo)
								}, toDisplayString(__props.promo ? "Застосовано" : "Застосувати"), 9, ["disabled"]),
								unref(promoForm).errors.code ? (openBlock(), createBlock("small", { key: 0 }, toDisplayString(unref(promoForm).errors.code), 1)) : __props.promo ? (openBlock(), createBlock("small", {
									key: 1,
									class: "checkout-promo-success"
								}, "Промокод " + toDisplayString(__props.promo.code) + " активовано", 1)) : createCommentVNode("", true)
							], 32)) : createCommentVNode("", true)]),
							__props.promo ? (openBlock(), createBlock("div", {
								key: 1,
								class: "checkout-discount-row checkout-promo-discount"
							}, [createVNode("span", null, "Знижка за промокодом"), createVNode("b", null, "− " + toDisplayString((__props.promo.discount / 100).toLocaleString("uk-UA")) + " ₴", 1)])) : createCommentVNode("", true),
							createVNode("div", { class: "checkout-amount-due" }, [createVNode("span", null, toDisplayString(unref(form).payment_method === "wayforpay_deposit" ? "Передплата зараз" : "До сплати"), 1), createVNode("b", null, toDisplayString(((unref(form).payment_method === "wayforpay_deposit" ? 15e3 : __props.amountDue) / 100).toLocaleString("uk-UA")) + " ₴", 1)]),
							unref(form).payment_method === "wayforpay_deposit" ? (openBlock(), createBlock("div", {
								key: 2,
								class: "checkout-summary-row"
							}, [createVNode("span", null, "Залишок при отриманні"), createVNode("b", null, toDisplayString(((__props.amountDue - 15e3) / 100).toLocaleString("uk-UA")) + " ₴", 1)])) : createCommentVNode("", true),
							createVNode("p", null, "Вартість доставки буде розрахована під час підтвердження замовлення."),
							createVNode("button", {
								class: "button",
								disabled: unref(form).processing
							}, toDisplayString(unref(form).processing ? "Оформлюємо…" : "Підтвердити замовлення"), 9, ["disabled"])
						])], 32)
					])];
				}),
				_: 1
			}, _parent));
			_push(`<!--]-->`);
		};
	}
});
//#endregion
//#region resources/js/Pages/Checkout.vue
var _sfc_setup = Checkout_vue_vue_type_script_setup_true_lang_default.setup;
Checkout_vue_vue_type_script_setup_true_lang_default.setup = (props, ctx) => {
	const ssrContext = useSSRContext();
	(ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/Pages/Checkout.vue");
	return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
var Checkout_default = Checkout_vue_vue_type_script_setup_true_lang_default;
//#endregion
export { Checkout_default as default };
