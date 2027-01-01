<?php

namespace App\Models;

use App\Enums\OrganizationRole;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A public creative identity, such as Jungle Fairies.
 */
#[Fillable(['name', 'slug', 'tagline', 'description', 'links', 'home_body', 'theme', 'custom_css', 'logo_path', 'favicon_path', 'notify_email', 'shipping_options', 'section_channels'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    private ?BrandDomain $primaryDomain = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['links' => 'array', 'theme' => 'array', 'shipping_options' => 'array', 'section_channels' => 'array'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<BrandDomain, $this> */
    public function domains(): HasMany
    {
        return $this->hasMany(BrandDomain::class);
    }

    /** @return HasMany<Gallery, $this> */
    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class)->orderBy('position')->orderBy('title');
    }

    /** @return HasMany<Tag, $this> */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class)->orderBy('name');
    }

    /** @return HasMany<BrandMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(BrandMember::class);
    }

    /** @return HasMany<BrandInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(BrandInvitation::class);
    }

    /** @return HasMany<BrandMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(BrandMedia::class);
    }

    /** @return HasMany<Service, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('position');
    }

    /** @return HasMany<Page, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class)->orderBy('position')->orderBy('title');
    }

    /** @return HasMany<Form, $this> */
    public function forms(): HasMany
    {
        return $this->hasMany(Form::class)->orderBy('name');
    }

    /** @return HasMany<Contact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /** @return HasMany<Inquiry, $this> */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /** @return HasMany<ProductCategory, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(ProductCategory::class)->orderBy('name');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<PaymentMethod, $this> */
    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class)->orderBy('id');
    }

    /** @return HasMany<FundingGoal, $this> */
    public function goals(): HasMany
    {
        return $this->hasMany(FundingGoal::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * Applications that sign in through the portal, such as a game.
     *
     * @return HasMany<OAuthClient, $this>
     */
    public function apps(): HasMany
    {
        return $this->hasMany(OAuthClient::class)->orderBy('name');
    }

    /** @return HasMany<DistributionChannel, $this> */
    public function channels(): HasMany
    {
        return $this->hasMany(DistributionChannel::class)->orderBy('name');
    }

    /** @return HasMany<DistributionPost, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(DistributionPost::class);
    }

    /**
     * The address search engines should use, even when a secondary domain is visited.
     */
    public function primaryDomain(): ?BrandDomain
    {
        return $this->primaryDomain ??= $this->domains()->orderByDesc('is_primary')->orderBy('id')->first();
    }

    /**
     * Where to send news about requests and orders.
     *
     * @return list<string>
     */
    public function notificationEmails(): array
    {
        return $this->notify_email !== null
            ? [$this->notify_email]
            : $this->organization->members()->where('role', OrganizationRole::Owner)->with('user')->get()->pluck('user.email')->all();
    }
}
