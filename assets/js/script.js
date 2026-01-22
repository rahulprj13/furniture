// Placeholder for future cart logic
// document.querySelectorAll('button').forEach(btn => {
//   btn.addEventListener('click', () => {
//     alert('Added to cart!');
//   });
// });




// Toggle mobile menu
const menuToggle = document.querySelector('.menu-toggle');
const navLinks = document.querySelector('.nav-links');

menuToggle.addEventListener('click', () => {
  navLinks.classList.toggle('show');
});





// //cart page script
// // Toggle mobile menu
// const menu  e = document.querySelector('.menu-toggle');
// const navLinks = document.querySelector('.nav-links');

// menuToggle.addEventListener('click', () => {
//   navLinks.classList.toggle('show');
// });

// AJAX Add-to-Cart + Modal
// (function(){
//   const forms = document.querySelectorAll('.add-to-cart-form');
//   const modal = document.getElementById('flash-modal');
//   const messageEl = document.getElementById('flash-message');
//   const closeBtn = modal ? modal.querySelector('.modal-close') : null;

//   if (!forms.length) return;

//   const showModal = (msg) => {
//     if (!modal) return;
//     if (messageEl && msg) messageEl.textContent = msg;
//     modal.style.display = 'flex';
//   };

//   const hideModal = () => {
//     if (!modal) return;
//     modal.style.display = 'none';
//   };

//   closeBtn && closeBtn.addEventListener('click', hideModal);
//   modal && modal.addEventListener('click', (e) => { if (e.target === modal) hideModal(); });

//   forms.forEach(form => {
//     form.addEventListener('submit', async function(e){
//       e.preventDefault();
//       const formData = new FormData(form);
//       formData.append('ajax', '1');
//       try {
//         const res = await fetch('products.php', { method: 'POST', body: formData });
//         const data = await res.json();
//         if (data && data.success) {
//           showModal(data.message || 'Item added to cart successfully');
//         } else {
//           showModal((data && data.message) || 'Failed to add item');
//         }
//       } catch (err) {
//         showModal('Network error, please try again');
//       }
//     });
//   });
// })();