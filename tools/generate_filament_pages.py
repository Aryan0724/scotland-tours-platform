"""Generates the small Filament page classes for each resource (dev tool).

Each entry: resource folder => (Resource class, model label, kinds of page).
Pages that already exist are never overwritten, so hand-written pages are safe.
"""
import pathlib

ROOT = pathlib.Path(__file__).resolve().parent.parent / 'app' / 'Filament' / 'Resources'

RESOURCES = {
    'Customers': ('CustomerResource', 'Customer', 'Customers', ['list', 'create', 'view', 'edit']),
    'Partners': ('PartnerResource', 'Partner', 'Partners', ['list', 'create', 'view', 'edit']),
    'PartnerStatements': ('PartnerStatementResource', 'PartnerStatement', 'PartnerStatements', ['manage']),
    'Drivers': ('DriverResource', 'Driver', 'Drivers', ['list', 'create', 'view', 'edit']),
    'Vehicles': ('VehicleResource', 'Vehicle', 'Vehicles', ['list', 'create', 'edit']),
    'VehicleTypes': ('VehicleTypeResource', 'VehicleType', 'VehicleTypes', ['manage']),
    'Locations': ('LocationResource', 'Location', 'Locations', ['manage']),
    'Zones': ('ZoneResource', 'Zone', 'Zones', ['manage']),
    'TransferRoutes': ('TransferRouteResource', 'TransferRoute', 'TransferRoutes', ['list', 'create', 'edit']),
    'Surcharges': ('SurchargeResource', 'Surcharge', 'Surcharges', ['manage']),
    'Extras': ('ExtraResource', 'Extra', 'Extras', ['manage']),
    'PromoCodes': ('PromoCodeResource', 'PromoCode', 'PromoCodes', ['manage']),
    'Leads': ('LeadResource', 'Lead', 'Leads', ['list', 'create', 'view', 'edit']),
    'MessageTemplates': ('MessageTemplateResource', 'MessageTemplate', 'MessageTemplates', ['manage']),
    'Pages': ('PageResource', 'Page', 'Pages', ['list', 'create', 'edit']),
    'Reviews': ('ReviewResource', 'Review', 'Reviews', ['manage']),
    'Banners': ('BannerResource', 'Banner', 'Banners', ['manage']),
    'Staff': ('StaffResource', 'Staff', 'Staff', ['manage']),
    'Roles': ('RoleResource', 'Role', 'Roles', ['manage']),
    'ActivityLog': ('ActivityResource', 'Activity', 'Activities', ['list']),
}

TEMPLATES = {
    'manage': ('Manage{plural}', 'ManageRecords', 'Filament\\Resources\\Pages\\ManageRecords', True),
    'list': ('List{plural}', 'ListRecords', 'Filament\\Resources\\Pages\\ListRecords', True),
    'create': ('Create{model}', 'CreateRecord', 'Filament\\Resources\\Pages\\CreateRecord', False),
    'view': ('View{model}', 'ViewRecord', 'Filament\\Resources\\Pages\\ViewRecord', 'edit'),
    'edit': ('Edit{model}', 'EditRecord', 'Filament\\Resources\\Pages\\EditRecord', 'view'),
}


def render(folder, resource, cls, base, base_fqn, header):
    uses = [f'App\\Filament\\Resources\\{folder}\\{resource}', base_fqn]
    actions = ''
    if header is True:
        uses.append('Filament\\Actions\\CreateAction')
        actions = 'CreateAction::make()'
    elif header == 'edit':
        uses.append('Filament\\Actions\\EditAction')
        actions = 'EditAction::make()'
    elif header == 'view':
        uses.append('Filament\\Actions\\ViewAction')
        actions = 'ViewAction::make()'
    body = f'''    protected static string $resource = {resource}::class;
'''
    if actions:
        body += f'''
    protected function getHeaderActions(): array
    {{
        return [
            {actions},
        ];
    }}
'''
    use_lines = '\n'.join(f'use {u};' for u in sorted(uses))
    return f'''<?php

declare(strict_types=1);

namespace App\\Filament\\Resources\\{folder}\\Pages;

{use_lines}

class {cls} extends {base}
{{
{body}}}
'''


if __name__ == '__main__':
    written = 0
    for folder, (resource, model, plural, kinds) in RESOURCES.items():
        for kind in kinds:
            name_tpl, base, base_fqn, header = TEMPLATES[kind]
            cls = name_tpl.format(model=model, plural=plural)
            # A view page only offers Edit when the resource has an edit page, and vice versa.
            if kind == 'view' and 'edit' not in kinds:
                header = False
            if kind == 'edit' and 'view' not in kinds:
                header = False
            if folder == 'ActivityLog':
                header = False
            path = ROOT / folder / 'Pages' / f'{cls}.php'
            path.parent.mkdir(parents=True, exist_ok=True)
            if path.exists():
                continue
            path.write_text(render(folder, resource, cls, base, base_fqn, header))
            written += 1
    print(f'wrote {written} pages')
