<div class="carousel reveal">
  <button class="car-btn prev" aria-label="Previous"><svg class="icon"><use href="#i-left"/></svg></button>
  <div class="carousel-track">
    @foreach($products as $p)@include('partials.product-card', ['p' => $p])@endforeach
  </div>
  <button class="car-btn next" aria-label="Next"><svg class="icon"><use href="#i-right"/></svg></button>
</div>
