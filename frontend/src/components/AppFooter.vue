<script setup>
import Icon from './Icon.vue'
</script>

<template>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <RouterLink to="/" class="logo">
            <span class="logo-mark"><Icon name="spark" :size="17" /></span>
            <span>Lumen</span>
          </RouterLink>
          <p>Considered objects for a quieter everyday. A small edit of skincare, lighting, textiles and useful things for the home.</p>
        </div>
        <div class="footer-col">
          <h3>Shop</h3>
          <RouterLink to="/shop">All products</RouterLink>
          <RouterLink to="/shop?featured=1">Featured</RouterLink>
          <RouterLink to="/shop?category=home">Home</RouterLink>
          <RouterLink to="/shop?category=skincare">Skincare</RouterLink>
        </div>
        <div class="footer-col">
          <h3>Account</h3>
          <RouterLink to="/profile">Profile</RouterLink>
          <RouterLink to="/orders">Order history</RouterLink>
          <RouterLink to="/wishlist">Wishlist</RouterLink>
          <RouterLink to="/cart">Cart</RouterLink>
        </div>
        <div class="footer-col">
          <h3>Demo notes</h3>
          <span>Laravel 12 + Vue 3</span>
          <span>Sanctum OTP login</span>
          <span>SSLCommerz demo</span>
          <span>MySQL 8 / MariaDB</span>
        </div>
      </div>
      <div class="footer-bottom">
        <span>© {{ new Date().getFullYear() }} Lumen Store. Demo project.</span>
        <span>Built with Laravel, Vue and a little patience.</span>
      </div>
    </div>
  </footer>
</template>
