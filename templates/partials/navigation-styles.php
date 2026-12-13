<style>
    .shared-topbar {
        height: 91px;
        background: #fff;
        border-bottom: 3px solid #2a7fb8;
    }

    .shared-topbar-inner {
        width: min(1180px, calc(100% - 40px));
        height: 91px;
        margin: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .shared-brand {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #203d61;
        font-size: 1rem;
        font-weight: 800;
        text-decoration: none;
    }

    .shared-brand-logo {
        display: block;
        width: 52px;
        height: 48px;
        object-fit: contain;
    }

    .shared-brand-name {
        color: #b31218;
    }

    .shared-brand-name small {
        display: block;
        color: #203d61;
        font-size: .72rem;
    }

    .shared-main-nav {
        display: flex;
        align-items: center;
        gap: 25px;
    }

    .shared-main-nav > span {
        margin-right: 20px;
        color: #697b8c;
    }

    .shared-main-nav > a {
        color: #203d61;
        font-size: .92rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .shared-main-nav > a:hover {
        text-decoration: none;
    }

    .shared-main-nav > a[aria-current="page"] {
        color: #2a7fb8;
    }

    .shared-main-nav .shared-nav-button {
        display: flex;
        align-items: center;
        min-height: 44px;
        margin-left: 15px;
        padding: 0 14px;
        border: 1px solid #e3e8ed;
        border-radius: 8px;
        background: #f8fafc;
        color: #203d61;
        text-decoration: none;
    }

    .shared-logout-form {
        margin: 0;
    }

    .shared-logout-button {
        min-height: 40px;
        padding: 8px 10px;
        border: 0;
        background: transparent;
        color: #203d61;
        font: inherit;
        font-size: .82rem;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
    }

    .shared-logout-button:hover {
        color: #2a7fb8;
    }

    @media (max-width: 820px) {
        .shared-topbar,
        .shared-topbar-inner {
            height: auto;
            min-height: 76px;
        }

        .shared-topbar-inner {
            padding: 12px 0;
            align-items: flex-start;
            flex-direction: column;
        }

        .shared-main-nav {
            width: 100%;
            overflow-x: auto;
            gap: 12px;
            padding-bottom: 2px;
        }

        .shared-main-nav > span {
            display: none;
        }

        .shared-main-nav .shared-nav-button {
            margin-left: 0;
        }
    }
</style>
