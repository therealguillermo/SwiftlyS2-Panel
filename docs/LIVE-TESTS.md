# What a person still has to test

Simulated players have checked that the panel and the plugins read and write the same data
([what was checked](POC.md#checked-beside-a-game-server)). They cannot sign in through Steam, be thrown off a server or
see an item in their hands. That takes a person in the game, and **nothing below is confirmed yet**.

Do the parts for the modules you use. Use a test server if you have one, and back up the database first.
Tick a box only when you saw it happen, and note the date and the versions in [Results](#results).

## Before you start

- [ ] The game server and the panel use the same database, and **Admin → Modules** shows your modules as healthy.
- [ ] You have a second Steam account or a friend. The parts marked **(2)** need two people, and you should not ban
      the account you administer the panel with.
- [ ] With VIPCore: your server is in the server list under **Admin → VIP**. If it is not, run
      `sw plugins reload VIPCore` in the server console a minute or so after the server started.
- [ ] With WeaponSkins: `SyncFromDatabaseWhenPlayerJoin` is `true`, or you type `!wp` in game after each change.

## Signing in

- [ ] Sign in through Steam. The panel shows your own name and picture, and the owner sees **Admin**.
- [ ] Sign out, then sign in with an account that has no role. It sees no **Admin**, and `/admin` is refused.

## Servers

- [ ] Join. The server shows you as a player, and the right map.
- [ ] Change the map, and leave. Both show on the panel within a minute or so.

## Admins

- [ ] **(2)** Ban somebody who is playing. They are kicked within about 30 seconds and cannot rejoin.
- [ ] **(2)** Lift the ban. They can join again.
- [ ] **(2)** Ban somebody for a few minutes. They can join again when it ends, without anybody lifting it.
- [ ] **(2)** Gag somebody who is playing: their chat is blocked. Mute them: nobody hears them. Lift both: both work again.
- [ ] Ban or gag from the in-game menu. It shows on the panel with the right player, staff member, reason and length.
- [ ] **(2)** Make somebody an admin on the panel. About a minute later their in-game commands work. Remove them: they stop.

## Ranks

- [ ] **(2)** Play several full rounds and leave. Kills, deaths, headshots, points and playtime on your profile match the game.
- [ ] Your place on the leaderboard matches the one the plugin shows in game.

## WeaponSkins

- [ ] Choose a weapon finish, a knife, gloves and an agent on the website, then join. You see all of them in game.
- [ ] Wear, name tag, stickers, charm and StatTrak look as they did on the website.
- [ ] Choose a different finish in the in-game menu. The website shows it.
- [ ] **(2)** Get a kill with a StatTrak weapon. The count goes up in game and on the website.

## VIPCore

- [ ] Give yourself a VIP group on the panel, then reconnect. You have its perks.
- [ ] Remove it and reconnect. The perks are gone.
- [ ] Give a very short VIP. The perks end by themselves, and the panel stops showing it.

## Economy and Shop

- [ ] Earn credits in game and leave. The website shows the same balance.
- [ ] Add credits on the panel while you play. You have them after you rejoin, and nothing you earned meanwhile is missing.
- [ ] While you play, the website does not let you buy or sell. About half a minute after you leave, it does.
- [ ] Buy an item on the website, join and equip it with `!inventory`. It works, and a timed item starts counting then.
- [ ] Sell it on the website and rejoin. It is gone, and the refund is there.
- [ ] Buy an item in game and leave. The website lists it.
- [ ] **(2)** Gift credits. Both balances are right.
- [ ] Without Admins, with Online check: the shop is closed while anybody plays, and opens about half a minute after the
      last one leaves.

## Real hosting

- [ ] Install a release on the web host you will use, through the installer in the browser.
- [ ] The web host reaches the game server over UDP: the map and the player count are shown on **Servers**.
- [ ] Two game servers share one database. Each shows its own players, and a ban or a VIP for one of them does not
      count on the other.
- [ ] Keep it running for an evening with real players. **Admin → Modules** stays healthy and `storage/logs` has no new errors.

## Results

Add a row for every run, also for what failed.

| Date | Parts | SwiftlyS2 and plugin versions | Result |
|---|---|---|---|
| | | | |
