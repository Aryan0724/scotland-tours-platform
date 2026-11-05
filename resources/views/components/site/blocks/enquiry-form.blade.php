@props(['heading' => null, 'intro' => null, 'service' => null])
<section class="band" id="enquire">
    <div class="wrap"><x-site.enquiry-form :heading="$heading" :intro="$intro" :service="$service" /></div>
</section>
