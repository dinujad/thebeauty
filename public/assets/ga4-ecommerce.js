window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}
document.addEventListener('DOMContentLoaded',function(){
 var p=document.querySelector('[data-ga4-view-item]');if(p){gtag('event','view_item',{currency:'LKR',value:parseFloat(p.dataset.price||0),items:[{item_id:p.dataset.sku,item_name:p.dataset.name,price:parseFloat(p.dataset.price||0),quantity:1}]})}
 document.querySelectorAll('form[action*="cart"]').forEach(function(f){f.addEventListener('submit',function(){gtag('event','add_to_cart',{currency:'LKR'})})});
 if(location.pathname.includes('/cart'))gtag('event','view_cart',{currency:'LKR'});
 if(location.pathname.includes('/checkout'))gtag('event','begin_checkout',{currency:'LKR'});
});
