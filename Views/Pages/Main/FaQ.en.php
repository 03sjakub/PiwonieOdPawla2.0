<?php
$payload = '
    <header>
    <h1>FAQ – Frequently Asked Questions</h1>
    </header>

    <Main>
        <div class="accordion-item">
        <div class="accordion-header">How to place an order?</div>
        <div class="accordion-content">
            <p>To place an order, follow these steps:</p>
            <ol>
            <li>Go to the <strong>Offer ' . $offerYear . '</strong> tab and find the peony you are interested in.</li>
            <li>If you want to choose a specific variety, color, or price range, use the filters:
                <ul>
                    <li>After selecting a color, the page will automatically refresh, displaying peonies in the selected color.</li>
                    <li>After selecting a price range, the page will automatically refresh, displaying peonies within that range.</li>
                    <li>To find a variety, type its name in the search bar and click the <strong>Filter</strong> button.</li>
                </ul>
            </li>
            <li>Enter the quantity and click <strong>Add to cart</strong>.</li>
            <li>After selecting products, click the cart icon in the top menu to review your cart.</li>
            <li>In the cart, you can modify the quantities or remove products completely.</li>
            <li>If everything is correct, click <strong>Checkout</strong> to proceed to the order finalization page.</li>
            <li>On the finalization page, review your products and their quantities. You can still modify or remove them.</li>
            <li>Click <strong>Proceed to delivery</strong>. Depending on whether you are logged in, you will be redirected:
                <ul>
                <li>If you are logged in, your address details will auto-fill and can be edited.</li>
                <li>If you are not logged in, you will be redirected to a page where you can <strong>log in, register</strong>, or <strong>continue without logging in</strong>.
                    <ul>
                    <li>After logging in, you will return to the delivery and payment page.</li>
                    <li>If you choose <strong>Continue without logging in</strong>, you will proceed to delivery and payment and will need to enter address details manually.</li>
                    <li>If you decide to register, after registering and logging in, you will return to step 4.</li>
                    </ul>
                </li>
                </ul>
            </li>
            <li>After entering delivery details and choosing a payment and shipping method, click <strong>Proceed to summary</strong> to review your information and order details.</li>
            <li>On the summary page, review your address, payment method, shipping method, and total cost including shipping.</li>
            <li>To finalize the order, accept the terms and conditions and click <strong>Place order</strong>.</li>
            <li>After successfully placing the order, you will be redirected to a confirmation page saying <strong>Your order has been placed</strong>.</li>
            </ol>
        </div>
        </div>

        <div class="accordion-item">
        <div class="accordion-header">Can I place an order without creating an account?</div>
        <div class="accordion-content">
            <p><strong>Yes</strong>, you can place an order without creating an account. However, having an account allows you to easily track your orders on the website, without relying only on email notifications.</p>
            <p>An account also allows automatic filling of your delivery details in future orders. You can edit them, but you don’t have to enter them each time.</p>
        </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">Can I place an order without providing an email address?</div>
            <div class="accordion-content">
                <p><strong>No</strong>, providing an email address is required to place an order. This allows us to send you updates on your order status and other important notifications.</p>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">How to create an account?</div>
            <div class="accordion-content">
                <p>
                To create an account:
                </p>
                <ul>
                <li><strong>On a laptop or desktop:</strong> hover over the <strong>Login</strong> button in the top menu, then click <strong>Register</strong>.</li>
                <li><strong>On a mobile device:</strong> open the menu, click <strong>Login</strong>, then select <strong>Register</strong>.</li>
                </ul>
                <p>
                Fill out the registration form with your details. <strong>Note that the login is permanently assigned to the account and cannot be changed later</strong>, so choose carefully before submitting.
                </p>
                <p>
                If the chosen login is already taken, you will see a message – this means someone else already registered it and you need to pick a different one.
                </p>
                <p>
                If the email address is already linked to an existing account, an appropriate message will appear. In this case, you can:
                </p>
                <ul>
                <li>go to <strong>login</strong>, if you remember your credentials,</li>
                <li>or use the <strong>password reset</strong> option if you don’t remember them.</li>
                </ul>
                <p>
                All data in the form is automatically validated (e.g., password length, email format, etc.). If any errors are found, they will be clearly marked with messages to help you correct them.
                </p>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">Can I create an account without an email address?</div>
            <div class="accordion-content">
                <p><strong>No</strong>, an email address is required to create an account. This allows us to send you updates on your order and other important messages.</p>
            </div>
        </div>

        <div class="accordion-item">
        <div class="accordion-header">Can I change my data after creating an account?</div>
        <div class="accordion-content">
            <p>Yes, after creating an account, you can edit your data — except for the login, which is fixed and cannot be changed.</p>
            <ul>
            <li><strong>On a laptop:</strong> click the <strong>Account</strong> tab in the top menu.</li>
            <li><strong>On a mobile device:</strong> open the menu and click <strong>Account</strong> twice.</li>
            </ul>
            <p>Then click <strong>Edit details</strong>.</p>
            <p>After making changes, click <strong>Save details</strong> to confirm them.</p>
        </div>
        </div>

        <div class="accordion-item">
        <div class="accordion-header">Can I change my password?</div>
        <div class="accordion-content">
            <p>Yes, you can change your password at any time. To do so, go to the <strong>Account</strong> tab, click <strong>Change password</strong>, then:</p>
            <ul>
            <li>Enter your <strong>current password</strong>,</li>
            <li>Enter your <strong>new password</strong>,</li>
            <li>Confirm your <strong>new password</strong>,</li>
            <li>Click <strong>Change password</strong>.</li>
            </ul>
        </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">How to reset the password?</div>
            <div class="accordion-content">
                <p>If you don\'t remember your password, you can easily reset it:</p>
                <ul>
                <li><strong>On a laptop:</strong> hover over <strong>Login</strong> in the top menu and click on it.</li>
                <li><strong>On a mobile device:</strong> open the menu and click <strong>Login</strong>.</li>
                <li>In the login form, click the <strong>"Forgot your password?"</strong> link.</li>
                </ul>
                <p>
                You will be asked to provide the email address associated with your account. 
                If the email is correct and exists in our database, you will receive a message with a link to reset your password.
                </p>
                <p>Click the link from the email and set a new password. If the password you enter doesn\'t meet the requirements, the system will notify you with an appropriate message.</p>
                <p>The link is valid for a limited time — make sure to click it as soon as possible.</p>
                <p>Once on the password reset page, enter the new password twice to confirm its correctness, then click <strong>Change password</strong>.</p>
                <p>After saving the new password, you can immediately log in to your account.</p>
            </div>
        </div>

    </Main>';

echo $payload;