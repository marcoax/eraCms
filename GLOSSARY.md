# eraCms

eraCms is an installable CMS whose initial setup establishes its database, privileged operator identity, and private administration entry point.

## Installation

**CMS Installation**:
The guided setup that prepares a new eraCms instance by coordinating its independent installation steps.
_Avoid_: Seed, setup script

**First Administrator**:
The initial privileged operator identity created explicitly for a new installation, with the `su` role and installation-specific credentials.
_Avoid_: Default administrator, seeded administrator

**Admin Path**:
The installation-specific URL prefix through which the administration interface is reached.
_Avoid_: Admin URL, backend path

## Access

**Password Policy**:
The single criterion every password must satisfy, wherever it is set — website, API, administration interface or installer. An installation may raise its minimum length, never lower it.
_Avoid_: Password regex, password rules

## Administration

**Admin Section**:
The unit the administration is organised in: one named area an operator lists, searches and edits, with its own fields, actions and permitted roles. A section names exactly one model, but the reverse does not hold — the same model may back several sections, each presenting it differently. It is the section, not the model, that a request targets, that roles are granted on, and that a sidebar relation points at when it reaches a related area.
_Avoid_: Module (except in the `eracms:make-module` command name), feature, entity, admin page, list

**Dashboard Group**:
The heading under which the administration lists an Admin Section, in the dashboard and in the sidebar, set by the section's `section` key. Groups and their labels are declared once, under `groups` in `config/eraCms/admin/list.php`; the dashboard heads every group with that label, the sidebar only the sections flagged `menu.top-bar.group`, and the others keep their own entry. It places a section, and an installation may hide a whole group: its sections leave the dashboard and the sidebar together, and return exactly as they were when the group is shown again. Hiding never disables or authorizes: a section of a hidden group stays reachable to the operators it grants.
_Avoid_: Section (alone), category, area

**Capability**:
A part of the website an installation chooses to have or not, globally: the Store, the Reserved Area, the newsletter, the contact form, the User API. A disabled Capability is gone from the website: visitors no longer see its pages, forms and links, and apps no longer reach its endpoints. It never touches the administration: its Admin Sections stay as they are. Disabling hides, never removes: data, tables and migrations stay, and enabling it again restores it as it was. A Capability may require another: it is off whenever the one it requires is off, whatever its own switch says. The Store requires the Reserved Area. Options inside a Capability, such as the wishlist or private prices, are not Capabilities, and neither are the website languages or the Admin API, which serves operators rather than the website.
_Avoid_: Feature, module, section, package

**Admin API**:
Programmatic access to Admin Sections for an operator, outside the administration interface. It is addressed by section, not by model, and grants exactly what the section grants that operator: a section exists in the Admin API as soon as it exists in the administration, unless it opts out, which shuts it to every operator alike. Website users have no access to it; their API is a separate one.
_Avoid_: Model API, operator API, developer API

**Search Field**:
A filter an operator fills in above an Admin Section list. Its type decides both the input the search bar draws and the constraint the list query applies; a field on a translated attribute matches a substring of the translation whatever its type. A date range filled on one side only matches that exact day, by choice: an operator can filter a single date, and writes both dates for an open-ended range.
_Avoid_: Search filter, searchable, filter input

**Row Group**:
The value that splits an Admin Section list into blocks: a section names one of its fields, and every run of consecutive rows sharing that field's value opens with a heading row. It is evaluated in order over the page being rendered, so a group spanning a page boundary opens again on the next page, and it is abandoned entirely when the request imposes its own ordering, since sorting scatters the runs. A section that names no field has no Row Group.
_Avoid_: Separator, group by separator, section marker

**Generated Field**:
A field of an Admin Section form whose value the operator can have produced on request — a code or a password — instead of typing it. What is produced, its kind and its length, is fixed by the section, never chosen by the operator, who supplies at most a prefix. It is offered only where the section declares the field, and only to an operator who holds a role on that section.
_Avoid_: Generator input, code field, token field

**Setting Domain**:
The functional area a setting belongs to, such as `website`, `privacy` or `newsletter`; every setting has exactly one. It names a purpose, not a vendor, and is free text rather than a fixed list. It is unrelated to a Domain, the named lookup list whose entries feed selectable values.
_Avoid_: Setting group, setting category, Domain (alone)

**SEO Completion**:
The completeness of a locale's explicitly supplied SEO title and description: Complete when both are filled, Incomplete when only one is filled, Missing when neither is filled. Content fallbacks and recommended-length warnings do not change SEO Completion, while search-engine exclusion and publication are separate choices.
_Avoid_: Translation completeness, SEO score

**SEO Language Status**:
A locale's summary of search-engine exclusion and SEO Completion: Hidden when exclusion is selected, otherwise Complete, Incomplete or Missing according to SEO Completion. A shared exclusion choice makes every locale Hidden, independently of content publication.
_Avoid_: Translation status, publication status

**SEO Suggestion**:
An AI-generated pair of SEO title and description for a content in one locale, based on its current content and the site's SEO guidelines. Offered in sets of three; it remains a proposal until the operator applies it, and becomes obsolete when its source content or the selected locale changes.
_Avoid_: Generated SEO, automatic SEO

**Placeholder Content**:
Filler text standing in for content not yet written, such as lorem ipsum. A locale whose sources contain it gets no SEO Suggestion: the operator is told the content is not finished yet.
_Avoid_: Fake content, dummy text

**Text Revision**:
An AI-generated proposal for one filled text field in one locale: either its grammar corrected or the text rewritten for clarity, in the same language and within the field's limit. On a wysiwyg the markup stays: the proposal keeps only the tags and attributes of the original, and its link and image addresses. It replaces the field only when the operator accepts it, and nothing is saved.
_Avoid_: Text correction, AI rewrite, proofreading

**AI Feature**:
A capability of the CMS that asks an AI model for its answer, such as SEO Suggestion, AI-generated Placeholder Content, Text Revision or the playground. Generation from a local pool or a simulated driver is not an AI Feature.
_Avoid_: AI function, AI tool

**AI Generation**:
One request an AI Feature sends to an AI model, successful or failed: who made it, for which section and locales, which model answered, what it consumed and what it returned. Its prompt is never kept.
_Avoid_: AI log, AI call, AI request, AI usage

## Translations

**Secondary Locale**:
A configured locale an operator translates content into, that is, any locale other than the application default. The default is not one: its values are written in the ordinary fields, while every Secondary Locale gets its own set of translated fields, in the administration as a collapsible box per locale. An installation with a single configured locale has no Secondary Locale at all.
_Avoid_: Extra language, non-default locale, translation language

**Translated Field**:
A model field as it appears across locales: a translated field of a Secondary Locale carries the locale in its form name (`{field}_{locale}`) and holds its value on the translation; anything else keeps the bare name and the model's own attribute. The convention has a single owner, `App\eraCms\Translatable\TranslatedField`, used both by the form renderer and by any module that needs to point at or read a locale's field.
_Avoid_: field name suffix convention, locale field naming

## Media

**Media Library**:
The media uploaded without a destination content. Membership is decided at upload time and never changes: a media enters the Library because it was uploaded there, and stays regardless of how many contents later point at it. A content refers to a Library media without owning it, so the same media serves any number of contents.
_Avoid_: File manager (that is the screen, not the set), unassociated media, orphan media

**Attached Media**:
A media owned by exactly one content, created while editing that content. It belongs to the content's gallery or documents and disappears with it. A media is either Attached or part of the Media Library, never both, and never moves between the two.
_Avoid_: Linked media, related media

**Cover Image**:
The single Media Library image a content elects to represent itself. The content refers to it without owning it, so the same image can be the Cover Image of any number of contents, and losing it leaves the content without a cover rather than broken. It is chosen explicitly and is never a consequence of uploading: filling a content's gallery does not give it a Cover Image.
_Avoid_: Featured image, main image, thumbnail

## Widgets

**Display Window**:
The optional date range within which a widget may appear on the website. Both bounds are optional and inclusive of the whole day; an absent bound means no limit on that side. It is evaluated at render time, never in a query, and it is distinct from the activation flag: the flag is the operator's manual switch, the Display Window is the schedule. A widget is visible only when it is both active and inside its Display Window. It never filters the administration, where expired or not yet started widgets stay listed and editable.
_Avoid_: Scheduling, validity period, publication dates

## Navigation

**Navigation Menu Type**:
The presentation an installation chooses for its main navigation. Exactly one is active at a time, and it governs both the shape of the menu and the markup its links are rendered with.
_Avoid_: Menu layout, menu style, header type

**Default Menu**:
The Navigation Menu Type that keeps top-level links visible in the bar, hiding them behind a control only on narrow viewports. Sub-menus open as floating panels anchored to their parent link.
_Avoid_: Classic menu, standard menu

**Slide Menu**:
The Navigation Menu Type that hides every link behind a single control at all viewport widths, revealing them in a panel that overlays the page below the bar and grows to fit its contents. Sub-menus expand in place rather than floating.
_Avoid_: Collapse menu, drawer, mobile menu

**Fullscreen Menu**:
The Navigation Menu Type that hides every link behind a single control at all viewport widths, revealing them in a panel that covers the whole viewport, the bar included. It differs from the Slide Menu only in how much it covers.
_Avoid_: Overlay menu, takeover menu

## Forms

**Listable**:
A model that can be offered as an option of a select, identified by a key column and shown by a label column. The website select and the developer list endpoint read the same key and label, so a model configured once serves both.
_Avoid_: Optionable, select model

## Store

**Customer price**: The price the current user pays for an article after applying their price list. Without a matching special price, it is the article's catalogue price.

**Attribute Group**:
A dimension along which a product varies, such as Colour or Size.
_Avoid_: Combination, feature, option

**Attribute**:
One value of an Attribute Group, such as Red or M.
_Avoid_: Option value, combination item

**Variant**:
A purchasable version of a product that takes exactly one Attribute from each of the product's Attribute Groups, with its own code, price and availability. An inactive Variant does not exist for customers; an active one is orderable only when it is available for order and has stock left, and otherwise stays visible as unavailable.
_Avoid_: Combination, product variation, SKU, in stock (for orderable)

**Checkout Quote**:
The single statement of what a Cart costs: products, discount, shipping, payment fee, tax and total, each rounded to two decimals, the total being the sum of the rounded lines. Every figure is derived from the Cart when asked, never stored on it; a line whose inputs are not chosen yet is absent from the total, and tax stays unknown until the Cart has an address. The page, PayPal and the placed Order all read the same Quote, so what the customer saw is what the Order records.
_Avoid_: Cart total, grand total, cart summary

**Price Rule**:
A discount a product grants on its own Cart lines, set by the operator per product and the same for every customer. A quantity tier takes a percentage off the customer's price when the product's quantity in the Cart — all its variants summed — falls within the tier's range, both ends included and an empty upper end meaning no limit; a product's tiers never overlap. A 3x2 makes one piece in every three free, counting all variants and freeing the cheapest pieces. A product grants either quantity tiers or a 3x2, never both. The discounted lines make up the products figure of the Checkout Quote, and a coupon then applies on top of it.
_Avoid_: Product discount, line discount, quantity discount

**Shipping Rate**:
What delivering a Cart costs by a shipping method, as answered by that method's shipping module — a stable id from the code-defined registry, plus the method's operational options (never credentials). Several methods may share a module with different options; existing methods use `standard`, the built-in rule. It is either an amount or an explicit refusal (destination not served), never a silent zero; a module that is missing or fails makes its method unavailable, with no other tariff standing in. The built-in rule charges the method's fee, nothing when the fee is zero, and nothing once the discounted products reach the method's free-shipping threshold; an empty or zero threshold means no free shipping.
_Avoid_: Shipping cost calculator, shipping service

**Checkout Blocker**:
A requirement a Cart does not yet meet for a given checkout step — empty cart, missing address, missing shipping method, shipping unavailable, missing payment method, below the minimum order. Each step declares the requirements it needs and placing the Order needs them all; the first blocker decides which step the customer is sent back to and what they are told. The minimum order applies to placement only, measured on the discounted products against the customer's company minimum when set, the installation's otherwise.
_Avoid_: Step check, placeable flag

**Order Notification**:
The mail that announces a placed Order, sent to the customer with a copy to the shop's order address. An Order counts as notified only once the full Order Notification has gone out — at placement or when an operator resends it — and it records when. A customer resending the mail from their own order list gets it without the shop's copy, so the Order stays unnotified. A send whose outcome is uncertain is left unnotified, and resending it may deliver a duplicate: accepted, since resending is a human decision.
_Avoid_: Order email, confirmation mail, order confirm

**Orphan Capture**:
A payment the gateway captured that matches no Order: the customer was charged and nothing was placed. A capture only becomes orphan once the return could no longer be placing its Order; from then on someone must refund it by hand, and the shop is alerted to do so.
_Avoid_: Lost payment, unmatched transaction
