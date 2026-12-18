<x-cms::widget.banner-slider
    album="hero"
    height="360px"
/>

<section class="home-section">
    <h2 class="home-section__title">Latest articles</h2>
    <x-cms::widget.articles
        sort="latest"
        :limit="6"
    />
</section>
