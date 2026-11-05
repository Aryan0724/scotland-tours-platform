<x-site.shell title="Request a quote" description="Tours, weddings, events and corporate travel in Scotland. Tell us what you need and we will reply with a quote.">
<x-site.page-head title="Request a quote" intro="Tours, weddings, corporate roadshows and anything that isn't a simple transfer. Tell us what you have in mind." :crumbs="[['Home', url('/')], ['Request a quote', route('site.enquiry')]]" />
<section class="band" style="padding-top:36px"><div class="wrap" style="max-width:52rem">
    <x-site.enquiry-form :service="$service" :subject="$subject" />
</div></section>
</x-site.shell>
