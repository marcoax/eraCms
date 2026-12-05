<?php

namespace App\eraCms\Domain\Address;

class AddressDecorator
{
    public string $label;

    public function __construct(public $address, public string $separator = '<br>') {}

    /**
     * @return string
     */
    public function __toString()
    {
        return $this->decorate();
    }

    public function decorate(): string
    {
        $display = $this->nameLine();
        $display .= $this->separator;
        $display .= $this->streetLine();
        $display .= $this->separator;
        $display .= $this->localityLine().' ('.$this->address->province.')';
        $display .= $this->separator;
        $display .= $this->address->country->name;
        if ($this->address->phone) {
            $display .= $this->separator;
            $display .= 'Tel: '.$this->address->phone;
        }
        if ($this->address->mobile) {
            $display .= $this->separator;
            $display .= 'Cell: '.$this->address->mobile;
        }
        if ($this->address->email) {
            $display .= $this->separator;
            $display .= 'Email: '.$this->address->email;
        }
        if ($this->address->vat) {
            $display .= $this->separator;
            $display .= __('store.address.fields.vat').':'.$this->address->vat;
        }

        return strip_tags($display, '<br>');
    }

    /** The name, street and locality for the collapsed checkout step. */
    public function shortAddressLabel(): string
    {
        $lines = [$this->nameLine(), $this->streetLine(), $this->localityLine()];

        return implode(' · ', array_filter(array_map(trim(...), $lines)));
    }

    private function nameLine(): string
    {
        return $this->address->firstname.' '.$this->address->lastname;
    }

    private function streetLine(): string
    {
        return $this->address->street.($this->address->number ? ', '.$this->address->number : '');
    }

    private function localityLine(): string
    {
        return $this->address->zip_code.' '.$this->address->city;
    }
}
