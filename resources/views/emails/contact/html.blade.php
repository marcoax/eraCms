@extends('emails.master.html')
@section('content')
	<p>{{ trans('website.mail_message.contact')}}:</p>
	<ul>
		<li><b>{{ trans('email.contact.name')}}</b>: {{ $contact->full_name }}</li>
		@if ($contact->company)
			<li><b>{{ trans('email.contact.company')}}</b>: {{ $contact->company }}</li>
		@endif
		<li><b>{{ trans('email.contact.email')}}</b>: {{ $contact->email }}</li>
		<li><b>{{ trans('website.phone')}}</b>: {{ $contact->phone }}</li>
	</ul>
	@if ($contact->product)
		<h5>{{ trans('email.contact.product') }}</h5>
		<p>{{ $contact->product->title }}</p>
	@endif
	<h5>{{ trans('email.contact.message')}}</h5>
	<p>{!! nl2br(e($contact->message)) !!}</p>
@endsection
