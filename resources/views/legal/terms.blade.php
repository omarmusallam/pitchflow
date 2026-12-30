<x-legal-layout title="Terms of Use">
    <p>These terms apply when you use {{ platform_settings()->app_name }}.</p>

    <h2>Your account</h2>
    <p>Use correct information and keep your password safe. You are responsible for what happens in your account.</p>

    <h2>Your content</h2>
    <p>Your proposals and client data stay yours. Check every proposal before you send it, including drafts written by the assistant, which can contain mistakes.</p>

    <h2>Agreements with your clients</h2>
    <p>An accepted proposal is an agreement between you and your client. We are not part of it. The online acceptance records a name and a time; it is not a qualified electronic signature. Whether it is enough for your case depends on the law that applies to you.</p>

    <h2>Not allowed</h2>
    <ul>
        <li>Sending unwanted messages</li>
        <li>Pretending to be someone else, or misleading clients</li>
        <li>Trying to access the data of other users or to disturb the service</li>
    </ul>

    <h2>The service</h2>
    <p>The service is provided as it is. It can change or be interrupted, so keep copies of documents that are important to you.</p>

    <h2>Contact</h2>
    <p>
        @if (platform_settings()->support_email)
            Write to {{ platform_settings()->support_email }}.
        @else
            Contact the operator of this website.
        @endif
    </p>
</x-legal-layout>
