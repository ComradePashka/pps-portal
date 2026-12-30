<?php

namespace App\Services\Distribution;

/**
 * One kind of social network. Add another by implementing this and listing it
 * in SocialNetworks; accounts are then created in the admin panel.
 */
interface SocialNetwork
{
    public function label(): string;

    /**
     * Account details the owner enters, as key => label.
     *
     * @return array<string, string>
     */
    public function credentialFields(): array;

    /**
     * Test the account and return its name on the network.
     *
     * @param  array<string, string>  $credentials
     *
     * @throws PublishingFailed
     */
    public function check(array $credentials): string;

    /**
     * @param  array<string, string>  $credentials
     *
     * @throws PublishingFailed
     */
    public function publish(array $credentials, ShareContent $content): PublishedPost;
}
