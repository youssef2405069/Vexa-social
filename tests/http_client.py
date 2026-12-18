"""Small cookie-aware HTTP client for the acceptance tests."""
from html.parser import HTMLParser
from http.cookiejar import CookieJar
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, ProxyHandler, Request


class FormInputs(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.inputs = {}
        self.feed(html)

    def handle_starttag(self, tag, attributes):
        attrs = dict(attributes)
        if tag == 'input' and 'name' in attrs:
            self.inputs[attrs['name']] = attrs.get('value', '')


class Browser:
    def __init__(self, base):
        self.base = base
        self.opener = build_opener(ProxyHandler({}), HTTPCookieProcessor(CookieJar()))

    def open(self, route, data=None, status=200, headers=None, binary=False):
        body = urlencode(data).encode() if isinstance(data, dict) else data
        try:
            response = self.opener.open(Request(self.base + route, data=body, headers=headers or {}), timeout=8)
        except HTTPError as error:
            response = error
        with response:
            body = response.read()
            html = body if binary else body.decode()
            check(response.code == status, f'{route}: expected {status}, got {response.code}')
            return html

    def submit(self, route, form, data, status=200):
        token = FormInputs(self.open(form)).inputs['csrf']
        return self.open(route, {'csrf': token, **data}, status)

    def register(self, username, password):
        return self.submit('signup', 'signup', {
            'username': username, 'display': username, 'email': username + '@example.test',
            'password': password, 'confirm_password': password,
        })

    def login(self, username, password, status=200):
        return self.submit('login', 'login', {'username': username, 'password': password}, status)


def check(condition, message):
    if not condition:
        raise AssertionError(message)


