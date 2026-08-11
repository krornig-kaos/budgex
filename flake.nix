{
  description = "Budgex — NativePHP Mobile v4 (Laravel 13, PHP 8.5)";

  inputs = {
    nixpkgs.url = "github:NixOS/nixpkgs/nixos-unstable";
    flake-utils.url = "github:numtide/flake-utils";
  };

  outputs = { self, nixpkgs, flake-utils }:
    flake-utils.lib.eachDefaultSystem (system:
      let
        pkgs = nixpkgs.legacyPackages.${system};
        openjdk = pkgs.openjdk17;

        php = pkgs.php85.buildEnv {
          extensions = { enabled, all }:
            enabled ++ (with all; [
              bcmath
              curl
              intl
              mbstring
              pcntl
              pdo_sqlite
              posix
              readline
              simplexml
              zip
            ]);
          extraConfig = ''
            memory_limit = 512M
            opcache.enable = 1
            opcache.enable_cli = 1
          '';
        };
      in
      {
        devShells.default = pkgs.mkShell {
          name = "budgex";

          buildInputs = [
            php
            php.packages.composer
            pkgs.sqlite
            openjdk
            pkgs.watchman
            (pkgs.python3.withPackages (python-pkgs: with python-pkgs; [
                pywatchman
            ]))
          ];

          shellHook = ''
            echo "  Budgex dev shell"
            echo "  PHP      $(php -v | head -1 | awk '{print $2}')"
            echo "  Composer $(composer --version 2>/dev/null | awk '{print $3}')"
            echo ""
          '';
        };
      });
}
