"""Generates the Eloquent models from one spec (dev tool; re-run after editing the spec).

Models with hand-written behaviour are listed in HANDWRITTEN and only generated if missing.
"""
import os
import pathlib

ROOT = pathlib.Path(__file__).resolve().parent.parent
HANDWRITTEN = {'Booking', 'Driver', 'Customer', 'Partner', 'Document', 'TransferRoute', 'PromoCode', 'Lead', 'Vehicle', 'Page'}

D = 'App\\Domain'
M = {
    # ---------------- Catalog ----------------
    ('Catalog', 'VehicleType'): dict(
        fillable=['code', 'name', 'example_models', 'description', 'passengers', 'luggage', 'sort_order', 'is_bookable'],
        casts={'passengers': 'integer', 'luggage': 'integer', 'sort_order': 'integer', 'is_bookable': 'boolean'},
        rels=[('hasOne', 'rate', 'VehicleRate'), ('hasMany', 'vehicles', f'{D}\\Fleet\\Models\\Vehicle'), ('hasMany', 'routeFares', 'RouteFare')],
        log=True,
    ),
    ('Catalog', 'Zone'): dict(
        fillable=['name', 'slug', 'description', 'latitude', 'longitude', 'radius_metres', 'postcode_prefixes', 'is_active'],
        casts={'latitude': 'float', 'longitude': 'float', 'radius_metres': 'integer', 'postcode_prefixes': 'array', 'is_active': 'boolean'},
        rels=[('hasMany', 'locations', 'Location')],
        log=True,
    ),
    ('Catalog', 'Location'): dict(
        fillable=['type', 'name', 'slug', 'code', 'address', 'postcode', 'latitude', 'longitude', 'zone_id', 'free_waiting_minutes', 'meeting_point', 'is_active', 'show_on_website'],
        casts={'type': f'{D}\\Catalog\\Enums\\LocationType', 'latitude': 'float', 'longitude': 'float', 'free_waiting_minutes': 'integer', 'is_active': 'boolean', 'show_on_website': 'boolean'},
        rels=[('belongsTo', 'zone', 'Zone')],
        log=True,
    ),
    ('Catalog', 'RouteFare'): dict(
        fillable=['route_id', 'vehicle_type_id', 'one_way_pence', 'return_pence'],
        casts={'one_way_pence': 'integer', 'return_pence': 'integer'},
        rels=[('belongsTo', 'route', 'TransferRoute', "'route_id'"), ('belongsTo', 'vehicleType', 'VehicleType')],
        log=True,
    ),
    ('Catalog', 'VehicleRate'): dict(
        fillable=['vehicle_type_id', 'per_mile_pence', 'minimum_fare_pence', 'starting_fee_pence', 'per_hour_pence', 'minimum_hours', 'full_day_pence', 'full_day_hours'],
        casts={k: 'integer' for k in ['per_mile_pence', 'minimum_fare_pence', 'starting_fee_pence', 'per_hour_pence', 'minimum_hours', 'full_day_pence', 'full_day_hours']},
        rels=[('belongsTo', 'vehicleType', 'VehicleType')],
        log=True,
    ),
    # ---------------- Pricing ----------------
    ('Pricing', 'Surcharge'): dict(
        fillable=['name', 'kind', 'value', 'stackable', 'start_time', 'end_time', 'days_of_week', 'start_date', 'end_date', 'dates', 'vehicle_type_ids', 'is_active'],
        casts={'kind': f'{D}\\Pricing\\Engine\\Rules\\AdjustmentKind', 'value': 'integer', 'stackable': 'boolean', 'days_of_week': 'array', 'start_date': 'date', 'end_date': 'date', 'dates': 'array', 'vehicle_type_ids': 'array', 'is_active': 'boolean'},
        rels=[], log=True,
    ),
    ('Pricing', 'Extra'): dict(
        fillable=['code', 'name', 'description', 'price_pence', 'per_leg', 'airport_pickup_only', 'free_on_airport_pickup', 'max_quantity', 'is_active', 'sort_order'],
        casts={'price_pence': 'integer', 'per_leg': 'boolean', 'airport_pickup_only': 'boolean', 'free_on_airport_pickup': 'boolean', 'max_quantity': 'integer', 'is_active': 'boolean', 'sort_order': 'integer'},
        rels=[], log=True,
    ),
    ('Pricing', 'PromoRedemption'): dict(
        fillable=['promo_code_id', 'booking_id', 'customer_id', 'discount_pence'],
        casts={'discount_pence': 'integer'},
        rels=[('belongsTo', 'promoCode', 'PromoCode'), ('belongsTo', 'booking', f'{D}\\Booking\\Models\\Booking'), ('belongsTo', 'customer', f'{D}\\Customer\\Models\\Customer')],
    ),
    # ---------------- Fleet ----------------
    ('Fleet', 'DriverShift'): dict(
        fillable=['driver_id', 'day_of_week', 'starts_at', 'ends_at'],
        casts={'day_of_week': 'integer'},
        rels=[('belongsTo', 'driver', 'Driver')],
    ),
    ('Fleet', 'DriverUnavailability'): dict(
        fillable=['driver_id', 'starts_at', 'ends_at', 'reason'],
        casts={'starts_at': 'datetime', 'ends_at': 'datetime'},
        rels=[('belongsTo', 'driver', 'Driver')],
    ),
    # ---------------- Partner ----------------
    ('Partner', 'PartnerRouteFare'): dict(
        fillable=['partner_id', 'route_id', 'vehicle_type_id', 'fare_pence'],
        casts={'fare_pence': 'integer'},
        rels=[('belongsTo', 'partner', 'Partner'), ('belongsTo', 'route', f'{D}\\Catalog\\Models\\TransferRoute', "'route_id'"), ('belongsTo', 'vehicleType', f'{D}\\Catalog\\Models\\VehicleType')],
        log=True,
    ),
    ('Partner', 'PartnerCommissionRule'): dict(
        fillable=['partner_id', 'route_id', 'service_type', 'kind', 'value'],
        casts={'kind': f'{D}\\Pricing\\Engine\\Rules\\AdjustmentKind', 'value': 'integer'},
        rels=[('belongsTo', 'partner', 'Partner'), ('belongsTo', 'route', f'{D}\\Catalog\\Models\\TransferRoute', "'route_id'")],
        log=True,
    ),
    ('Partner', 'PartnerStatement'): dict(
        fillable=['partner_id', 'number', 'period_start', 'period_end', 'bookings_count', 'bookings_value_pence', 'commission_pence', 'invoice_total_pence', 'status', 'approved_by', 'approved_at', 'sent_at', 'paid_at'],
        casts={'period_start': 'date', 'period_end': 'date', 'bookings_count': 'integer', 'bookings_value_pence': 'integer', 'commission_pence': 'integer', 'invoice_total_pence': 'integer', 'status': f'{D}\\Partner\\Enums\\StatementStatus', 'approved_at': 'datetime', 'sent_at': 'datetime', 'paid_at': 'datetime'},
        rels=[('belongsTo', 'partner', 'Partner'), ('hasMany', 'commissions', 'PartnerCommission'), ('belongsTo', 'approver', 'App\\Models\\User', "'approved_by'")],
        log=True,
    ),
    ('Partner', 'PartnerCommission'): dict(
        fillable=['partner_id', 'booking_id', 'partner_statement_id', 'booking_value_pence', 'amount_pence', 'status'],
        casts={'booking_value_pence': 'integer', 'amount_pence': 'integer', 'status': f'{D}\\Partner\\Enums\\CommissionStatus'},
        rels=[('belongsTo', 'partner', 'Partner'), ('belongsTo', 'booking', f'{D}\\Booking\\Models\\Booking'), ('belongsTo', 'statement', 'PartnerStatement', "'partner_statement_id'")],
    ),
    # ---------------- Booking ----------------
    ('Booking', 'BookingStatusChange'): dict(
        fillable=['booking_id', 'from_status', 'to_status', 'actor_type', 'actor_id', 'note'],
        casts={'from_status': f'{D}\\Booking\\Enums\\BookingStatus', 'to_status': f'{D}\\Booking\\Enums\\BookingStatus', 'created_at': 'datetime'},
        rels=[('belongsTo', 'booking', 'Booking'), ('morphTo', 'actor', None)],
        extra="    public const UPDATED_AT = null;\n",
    ),
    ('Booking', 'BookingChangeRequest'): dict(
        fillable=['booking_id', 'requested_by', 'changes', 'new_total_pence', 'new_quote_snapshot', 'status', 'reviewed_by', 'reviewed_at', 'review_note'],
        casts={'changes': 'array', 'new_total_pence': 'integer', 'new_quote_snapshot': 'array', 'status': f'{D}\\Booking\\Enums\\ChangeRequestStatus', 'reviewed_at': 'datetime'},
        rels=[('belongsTo', 'booking', 'Booking'), ('belongsTo', 'reviewer', 'App\\Models\\User', "'reviewed_by'")],
    ),
    # ---------------- Payments ----------------
    ('Payments', 'Payment'): dict(
        fillable=['booking_id', 'kind', 'provider', 'provider_reference', 'method', 'amount_pence', 'status', 'reason', 'processed_by', 'meta'],
        casts={'kind': f'{D}\\Payments\\Enums\\PaymentKind', 'status': f'{D}\\Payments\\Enums\\PaymentRecordStatus', 'amount_pence': 'integer', 'meta': 'array'},
        rels=[('belongsTo', 'booking', f'{D}\\Booking\\Models\\Booking'), ('belongsTo', 'processor', 'App\\Models\\User', "'processed_by'")],
        log=True,
    ),
    # ---------------- CRM ----------------
    ('Crm', 'LeadActivity'): dict(
        fillable=['lead_id', 'user_id', 'type', 'body', 'occurred_at'],
        casts={'type': f'{D}\\Crm\\Enums\\LeadActivityType', 'occurred_at': 'datetime'},
        rels=[('belongsTo', 'lead', 'Lead'), ('belongsTo', 'user', 'App\\Models\\User')],
    ),
    ('Crm', 'Quotation'): dict(
        fillable=['lead_id', 'number', 'items', 'total_pence', 'valid_until', 'status', 'terms', 'created_by', 'sent_at'],
        casts={'items': 'array', 'total_pence': 'integer', 'valid_until': 'date', 'status': f'{D}\\Crm\\Enums\\QuotationStatus', 'sent_at': 'datetime'},
        rels=[('belongsTo', 'lead', 'Lead'), ('belongsTo', 'author', 'App\\Models\\User', "'created_by'")],
        log=True,
    ),
    # ---------------- Messaging ----------------
    ('Messaging', 'MessageTemplate'): dict(
        fillable=['key', 'channel', 'name', 'subject', 'body', 'is_enabled', 'send_offset_minutes'],
        casts={'channel': f'{D}\\Messaging\\Enums\\MessageChannel', 'is_enabled': 'boolean', 'send_offset_minutes': 'integer'},
        rels=[], log=True,
    ),
    ('Messaging', 'MessageLog'): dict(
        fillable=['template_key', 'channel', 'recipient', 'subject_type', 'subject_id', 'status', 'provider_reference', 'error'],
        casts={'channel': f'{D}\\Messaging\\Enums\\MessageChannel', 'created_at': 'datetime'},
        rels=[('morphTo', 'subject', None)],
        extra="    public const UPDATED_AT = null;\n",
    ),
    # ---------------- Content ----------------
    ('Content', 'Page'): dict(
        fillable=['template', 'slug', 'title', 'meta_title', 'meta_description', 'heading', 'body', 'route_id', 'location_id', 'partner_id', 'faqs', 'is_published', 'published_at'],
        casts={'template': f'{D}\\Content\\Enums\\PageTemplate', 'faqs': 'array', 'is_published': 'boolean', 'published_at': 'datetime'},
        rels=[('belongsTo', 'route', f'{D}\\Catalog\\Models\\TransferRoute', "'route_id'"), ('belongsTo', 'location', f'{D}\\Catalog\\Models\\Location'), ('belongsTo', 'partner', f'{D}\\Partner\\Models\\Partner')],
        soft=True, log=True,
    ),
    ('Content', 'Review'): dict(
        fillable=['author_name', 'author_location', 'rating', 'body', 'source', 'booking_id', 'is_published', 'reviewed_on'],
        casts={'rating': 'integer', 'is_published': 'boolean', 'reviewed_on': 'date'},
        rels=[('belongsTo', 'booking', f'{D}\\Booking\\Models\\Booking')],
    ),
    ('Content', 'Banner'): dict(
        fillable=['message', 'link_url', 'starts_at', 'ends_at', 'is_active'],
        casts={'starts_at': 'datetime', 'ends_at': 'datetime', 'is_active': 'boolean'},
        rels=[],
    ),
}

REL_TYPES = {'belongsTo': 'BelongsTo', 'hasMany': 'HasMany', 'hasOne': 'HasOne', 'morphTo': 'MorphTo', 'belongsToMany': 'BelongsToMany'}


def fqcn(module, cls):
    if cls is None or '\\' in cls:
        return cls
    return f'{D}\\{module}\\Models\\{cls}'


def render(module, name, spec):
    ns = f'{D}\\{module}\\Models'
    uses = {'Illuminate\\Database\\Eloquent\\Model', 'Illuminate\\Database\\Eloquent\\Factories\\HasFactory'}
    traits = ['HasFactory']
    if spec.get('soft'):
        uses.add('Illuminate\\Database\\Eloquent\\SoftDeletes')
        traits.append('SoftDeletes')
    if spec.get('log'):
        uses.add('App\\Support\\Audit\\LogsChanges')
        traits.append('LogsChanges')
    rel_code = []
    for rel in spec['rels']:
        kind, method, target = rel[0], rel[1], rel[2]
        extra = (', ' + rel[3]) if len(rel) > 3 else ''
        uses.add('Illuminate\\Database\\Eloquent\\Relations\\' + REL_TYPES[kind])
        target_fq = fqcn(module, target)
        if kind == 'morphTo':
            body = 'return $this->morphTo();'
            doc = ''
        else:
            short = target_fq.split('\\')[-1]
            if target_fq.rsplit('\\', 1)[0] != ns:
                uses.add(target_fq)
            body = f'return $this->{kind}({short}::class{extra});'
            doc = f'    /** @return {REL_TYPES[kind]}<{short}, $this> */\n'
        rel_code.append(f"{doc}    public function {method}(): {REL_TYPES[kind]}\n    {{\n        {body}\n    }}\n")
    casts = '\n'.join(f"            '{k}' => {v.split(chr(92))[-1] + '::class' if chr(92) in v else repr(v)}," for k, v in spec['casts'].items())
    for v in spec['casts'].values():
        if '\\' in v:
            uses.add(v)
    fillable = ',\n        '.join(f"'{f}'" for f in spec['fillable'])
    table = spec.get('table')
    out = ['<?php', '', 'declare(strict_types=1);', '', f'namespace {ns};', '']
    out += [f'use {u};' for u in sorted(uses)]
    out += ['', f'class {name} extends Model', '{', f'    use {", ".join(traits)};', '']
    if table:
        out += [f"    protected $table = '{table}';", '']
    if spec.get('extra'):
        out += [spec['extra']]
    out += ['    /** @var list<string> */', '    protected $fillable = [', f'        {fillable},', '    ];', '']
    out += ['    /** @return array<string, string> */', '    protected function casts(): array', '    {', '        return [', casts, '        ];', '    }']
    for r in rel_code:
        out += ['', r.rstrip('\n')]
    out += ['}', '']
    return '\n'.join(out)


if __name__ == '__main__':
    written = 0
    for (module, name), spec in M.items():
        path = ROOT / 'app' / 'Domain' / module / 'Models' / f'{name}.php'
        path.parent.mkdir(parents=True, exist_ok=True)
        if name in HANDWRITTEN and path.exists():
            continue
        path.write_text(render(module, name, spec))
        written += 1
    print(f'wrote {written} models')
